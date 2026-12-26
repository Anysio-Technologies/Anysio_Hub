<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\Plan;
use App\Models\Product;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\Geo\IpCountry;
use App\Services\InvitationService;
use App\Services\PlanCodeService;
use App\Services\PreparedAccountService;
use App\Services\RegistrationService;
use App\Services\SubscriptionService;
use App\Support\AccountPayload;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

/** Server-to-server account calls made by products. */
class AccountController extends Controller
{
    public function invite(Request $request, InvitationService $invitations): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'notify' => ['sometimes', 'boolean'],
        ]);

        $user = $invitations->invite($request->attributes->get('product'), $data['email'], $data['name'], $request->boolean('notify', true));

        return response()->json(['user' => AccountPayload::user($user), 'created' => (bool) $user->was_created], $user->was_created ? 201 : 200);
    }

    /**
     * A product's own sign-up form creates the Anysio account here, so the person can then sign in
     * with the one Hub login. A plan code must belong to the calling product. The product sends the
     * customer's own IP address (ip_address), which gives the account its country; the request itself
     * comes from the product's server, so its address says nothing about the customer.
     */
    public function register(Request $request, RegistrationService $registration, IpCountry $ipCountry, PlanCodeService $planCodes): JsonResponse
    {
        /** @var Product $product */
        $product = $request->attributes->get('product');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', Rules\Password::defaults()],
            'company_name' => ['nullable', 'string', 'max:255'],
            'plan_code' => ['nullable', 'string', 'max:100'],
            'account_role' => ['nullable', 'string', 'max:50'],
            'terms_accepted' => ['accepted'],
            'ip_address' => ['nullable', 'ip'],
            // What the subscription is for inside the product, e.g. an Anysio Web site id, and its name.
            'reference' => ['nullable', 'string', 'max:64'],
            'label' => ['nullable', 'string', 'max:255'],
        ], [
            'email.unique' => 'This email already has an Anysio account. Sign in instead, or use "Forgot your password?".',
        ]);
        $data['email'] = mb_strtolower($data['email']);
        $country = $ipCountry->forIp($data['ip_address'] ?? null);

        $plan = null;
        if (filled($data['plan_code'] ?? null)) {
            $planCodes->throttle([$data['ip_address'] ?? null, 'register:'.$data['email']]);
            ['plan' => $plan] = $planCodes->resolve($data['plan_code'], $product, $data['email'], $country);
        }
        $roles = array_keys(config('hub.product_roles.'.$product->key, []));
        if ($plan && $roles !== []) {
            $request->validate(['account_role' => ['required', Rule::in($roles)]]);
        }

        $user = $registration->register([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'company_name' => $data['company_name'] ?? null,
            'plan_code' => $plan ? $data['plan_code'] : null,
            'product' => $product,
            'reference' => $data['reference'] ?? '',
            'label' => $data['label'] ?? null,
            'account_role' => $plan && $roles !== [] ? $data['account_role'] : null,
            'country' => $country,
        ], $data['ip_address'] ?? $request->ip());

        event(new Registered($user));

        $subscription = $user->subscriptions()->where('product_id', $product->id)->where('reference', $data['reference'] ?? '')->first();

        return response()->json([
            'user' => AccountPayload::user($user),
            'subscription' => $subscription ? AccountPayload::subscription($subscription) : null,
        ], 201);
    }

    /**
     * Anysio sets a product up for a business before it signs up: an account nobody can sign in to yet, with a
     * free trial that has not started. The same key always gives the same account.
     */
    public function prepare(Request $request, PreparedAccountService $prepared): JsonResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
            'name' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'size:2', 'alpha', 'uppercase'],
            'plan_code' => ['required', 'string', 'max:100'],
        ]);
        $subscription = $prepared->prepare($request->attributes->get('product'), $data['key'], $data['name'], $data['country'], $data['plan_code']);

        return response()->json([
            'user' => AccountPayload::user($subscription->user),
            'subscription' => AccountPayload::subscription($subscription),
        ], $subscription->wasRecentlyCreated ? 201 : 200);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        return response()->json(['user' => AccountPayload::user($user), 'products' => AccountPayload::products($user, $request->attributes->get('product'))]);
    }

    public function subscription(Request $request, User $user): JsonResponse
    {
        $subscription = $user->subscriptions()->where('product_id', $request->attributes->get('product')->id)->first();

        return response()->json(['subscription' => $subscription ? AccountPayload::subscription($subscription) : null]);
    }

    /** The plans a demo customer can move to, and whether they may choose one now. */
    public function plans(Request $request, User $user, SubscriptionService $billing): JsonResponse
    {
        $product = $request->attributes->get('product');
        $subscription = $user->subscriptions()->where('product_id', $product->id)->first();

        return response()->json([
            'can_choose' => $billing->canChoosePlan($subscription),
            'plans' => $billing->choosablePlans($product->id)->map(fn (Plan $plan) => [
                'id' => $plan->id,
                'ref_code' => $plan->ref_code,
                'name' => $plan->name,
                'price_mode' => $plan->price_mode,
                'price' => $plan->price,
                'commission_rate' => $plan->commission_rate,
                'limits' => (object) ($plan->limits ?? []),
            ])->all(),
        ]);
    }

    /** A demo customer chose a plan. Returns the subscription and, for a paid plan, its first invoice. */
    public function choosePlan(Request $request, User $user, SubscriptionService $billing): JsonResponse
    {
        $product = $request->attributes->get('product');
        $data = $request->validate(['plan_id' => ['required', 'string']]);
        $subscription = $user->subscriptions()->where('product_id', $product->id)->first();
        $plan = Plan::where('product_id', $product->id)->find($data['plan_id']);
        if (! $subscription || ! $plan) {
            throw ValidationException::withMessages(['plan_id' => 'Please choose one of the packages shown.']);
        }

        $subscription = $billing->choosePlan($subscription, $plan);
        $invoice = $subscription->invoices()->open()->latest()->first();

        return response()->json([
            'subscription' => AccountPayload::subscription($subscription->fresh()),
            'invoice' => $invoice ? AccountPayload::invoice($invoice) : null,
        ]);
    }

    /**
     * A customer uploaded a payment receipt in the product. It waits here for a platform admin to review;
     * the product hears the outcome through the invoice.updated webhook.
     */
    public function submitPayment(Request $request, User $user, SubscriptionInvoice $invoice, SubscriptionService $billing): JsonResponse
    {
        if ($invoice->user_id !== $user->id || $invoice->subscription->product_id !== $request->attributes->get('product')->id) {
            return response()->json(['message' => 'This invoice does not belong to this account.'], 404);
        }
        $data = $request->validate([
            'id' => ['required', 'ulid'],
            'reference' => ['nullable', 'string', 'max:100'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        if ($existing = SubscriptionPayment::find($data['id'])) {
            return response()->json(['payment' => ['id' => $existing->id, 'status' => $existing->status]]);
        }
        if ($invoice->payments()->where('status', SubscriptionPayment::STATUS_PENDING)->exists()) {
            return response()->json(['message' => 'A receipt for this invoice is already waiting for review.'], 422);
        }

        $payment = $billing->submitPayment($invoice, $user, [
            'id' => $data['id'],
            'reference' => $data['reference'] ?? null,
            'proof_path' => $request->file('proof')->store('payment-proofs/'.$invoice->id, 'local'),
        ]);

        return response()->json(['payment' => ['id' => $payment->id, 'status' => $payment->status]], 201);
    }

    public function organisation(Organisation $organisation): JsonResponse
    {
        return response()->json(['organisation' => AccountPayload::organisation($organisation)]);
    }
}
