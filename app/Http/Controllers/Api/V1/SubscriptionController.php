<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\PaymentDetail;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use App\Services\DocumentRenderer;
use App\Services\Geo\IpCountry;
use App\Services\PlanCodeService;
use App\Services\SubscriptionService;
use App\Services\TrialGuard;
use App\Support\AccountPayload;
use App\Support\TrialIdentifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Package codes and subscriptions for products where one person can hold several subscriptions,
 * one per thing they run in the product (Anysio Web: one per website, `reference` = the site id).
 * A product only ever sees and changes its own subscriptions.
 */
class SubscriptionController extends Controller
{
    /**
     * What a package code gives, before the person confirms: package, free days, then the price for
     * their country. Pass user_id for a signed-in person, or ip_address for someone signing up.
     */
    public function preview(Request $request, string $code, PlanCodeService $planCodes, IpCountry $ipCountry): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['nullable', 'ulid'],
            'ip_address' => ['nullable', 'ip'],
            'email' => ['nullable', 'email'],
        ]);
        $user = filled($data['user_id'] ?? null) ? User::find($data['user_id']) : null;
        $country = $user ? $user->country : $ipCountry->forIp($data['ip_address'] ?? null);

        $planCodes->throttle([$data['ip_address'] ?? null, $user?->id, 'preview:'.$this->product($request)->id]);
        $preview = $planCodes->preview($code, $this->product($request), $user?->email ?? ($data['email'] ?? null), $country);

        return response()->json(['package' => [
            'name' => $preview['plan']->name,
            'ref_code' => $preview['plan']->ref_code,
            'interval' => $preview['interval'],
            'trial_days' => $preview['trial_days'],
            'currency' => $preview['currency'],
            'amount' => $preview['amount'],
            'price' => $preview['price'],
            'country' => $country,
            'limits' => (object) ($preview['plan']->limits ?? []),
        ]]);
    }

    /** All of this product's subscriptions for the account, e.g. one per website. */
    public function index(Request $request, User $user): JsonResponse
    {
        $subscriptions = $user->subscriptions()->where('product_id', $this->product($request)->id)
            ->with(['plan', 'product'])->orderBy('created_at')->get();

        return response()->json(['subscriptions' => $subscriptions->map(fn (Subscription $s) => AccountPayload::subscription($s))->values()]);
    }

    /**
     * This product's invoices for the account, newest first, and the bank account to pay into.
     * Products show them (e.g. Anysio Web's payment pop-up); invoice.updated webhooks keep them current.
     */
    public function invoices(Request $request, User $user): JsonResponse
    {
        $invoices = SubscriptionInvoice::where('user_id', $user->id)
            ->whereHas('subscription', fn ($query) => $query->where('product_id', $this->product($request)->id))
            ->with(['subscription.product', 'payments'])->latest()->limit(100)->get();

        return response()->json([
            'invoices' => $invoices->map(fn (SubscriptionInvoice $invoice) => AccountPayload::invoice($invoice))->values(),
            'pay_to' => PaymentDetail::current()->toPayload(),
        ]);
    }

    /** One of this product's invoices as a printable document, for the product's own "View invoice" button. */
    public function invoiceDocument(Request $request, User $user, SubscriptionInvoice $invoice, DocumentRenderer $renderer): JsonResponse
    {
        $invoice->load(['user', 'subscription.plan', 'subscription.product', 'documentTemplate']);
        if ($invoice->user_id !== $user->id || $invoice->subscription->product_id !== $this->product($request)->id) {
            return response()->json(['message' => 'This invoice does not belong to this account.'], 404);
        }

        return response()->json(['title' => 'Invoice '.$invoice->invoice_no, 'html' => $renderer->invoice($invoice)]);
    }

    /** Adds a subscription with a package code, e.g. for a new website. Sending the same reference again returns it. */
    public function store(Request $request, User $user, PlanCodeService $planCodes): JsonResponse
    {
        $product = $this->product($request);
        $data = $request->validate([
            'plan_code' => ['required', 'string', 'max:100'],
            'reference' => ['required', 'string', 'max:64'],
            'label' => ['nullable', 'string', 'max:255'],
            'ip_address' => ['nullable', 'ip'],
        ]);

        $existing = $user->subscriptions()->where('product_id', $product->id)->where('reference', $data['reference'])->first();
        if ($existing && $existing->plan_id !== null) {
            return response()->json(['subscription' => AccountPayload::subscription($existing)]);
        }

        $planCodes->throttle([$data['ip_address'] ?? null, $user->id]);
        $subscription = $planCodes->redeem($user, $data['plan_code'], $product, [
            'reference' => $data['reference'],
            'label' => $data['label'] ?? null,
            'ip_address' => $data['ip_address'] ?? null,
        ]);

        return response()->json(['subscription' => AccountPayload::subscription($subscription->fresh())], 201);
    }

    /**
     * Names a subscription, or links the one made at sign-up (no reference yet) to the website the
     * person then created. A reference can't be moved once set.
     */
    public function update(Request $request, User $user, Subscription $subscription): JsonResponse
    {
        $product = $this->product($request);
        $this->ensureOwned($product, $user, $subscription);
        $data = $request->validate([
            'reference' => ['sometimes', 'string', 'max:64', Rule::unique('subscriptions')
                ->where('product_id', $product->id)->where('user_id', $user->id)->ignore($subscription->id)],
            'label' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        if (array_key_exists('reference', $data) && $subscription->reference !== '' && $subscription->reference !== $data['reference']) {
            throw ValidationException::withMessages(['reference' => 'This subscription is already linked to something else.']);
        }
        $subscription->update($data);

        return response()->json(['subscription' => AccountPayload::subscription($subscription)]);
    }

    /**
     * Before something goes live (Anysio Web: publishing), the product sends what identifies the business. In a
     * free trial, `allowed` is false when another account already used one of them; `matched` says which types.
     */
    public function claimTrial(Request $request, User $user, Subscription $subscription, TrialGuard $trials): JsonResponse
    {
        $this->ensureOwned($this->product($request), $user, $subscription);
        $data = $request->validate([
            'identifiers' => ['required', 'array:'.implode(',', TrialIdentifier::PRODUCT_TYPES)],
            'identifiers.*' => ['array', 'max:20'],
            'identifiers.*.*' => ['string', 'max:255'],
        ]);
        $matched = $trials->claim($subscription, $data['identifiers']);

        return response()->json(['allowed' => $matched === [], 'matched' => $matched]);
    }

    /** The customer wants to pay now, before the free trial ends. Asking again returns the same open invoice. */
    public function payEarly(Request $request, User $user, Subscription $subscription, SubscriptionService $billing): JsonResponse
    {
        $this->ensureOwned($this->product($request), $user, $subscription);
        $invoice = $billing->issueEarlyInvoice($subscription);

        return response()->json(['invoice' => AccountPayload::invoice($invoice->fresh(['subscription.product', 'payments']))]);
    }

    private function ensureOwned(Product $product, User $user, Subscription $subscription): void
    {
        abort_unless($subscription->user_id === $user->id && $subscription->product_id === $product->id,
            404, 'This subscription does not belong to this account.');
    }

    private function product(Request $request): Product
    {
        return $request->attributes->get('product');
    }
}
