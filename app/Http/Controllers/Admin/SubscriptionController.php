<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $subscriptions = Subscription::with(['user', 'product', 'plan'])
            ->when($search !== '', fn ($q) => $q->whereHas('user', fn ($q) => $q
                ->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->latest('updated_at')->paginate(25)->withQueryString();

        return view('admin.subscriptions.index', compact('subscriptions', 'search'));
    }

    public function edit(Subscription $subscription): View
    {
        return view('admin.subscriptions.edit', [
            'subscription' => $subscription->load(['user', 'product', 'invoices.payments']),
            'plans' => Plan::where('product_id', $subscription->product_id)->orderBy('name')->get(),
            'roles' => config('hub.product_roles.'.$subscription->product->key, []),
            'features' => config('hub.product_features.'.$subscription->product->key, []),
        ]);
    }

    public function update(Request $request, Subscription $subscription): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => ['nullable', Rule::exists('plans', 'id')->where('product_id', $subscription->product_id)],
            'account_role' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::in(Subscription::STATUSES)],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'discount_rate' => ['required', 'integer', 'min:0', 'max:100'],
            'extra_quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'trial_allowed' => ['boolean'],
            'features' => ['array'],
            'features.*' => [Rule::in(array_keys(config('hub.product_features.'.$subscription->product->key, [])))],
        ]);
        if (($data['plan_id'] ?? null) && $data['plan_id'] !== $subscription->plan_id && Plan::find($data['plan_id'])?->isDemo()) {
            throw ValidationException::withMessages(['plan_id' => SubscriptionService::DEMO_USED_MESSAGE]);
        }
        $data['features'] = array_values(array_unique($data['features'] ?? []));
        if ($subscription->trial_ends_at) {
            $data['trial_check'] = $request->boolean('trial_allowed')
                ? Subscription::TRIAL_ALLOWED
                : ($subscription->trial_check === Subscription::TRIAL_ALLOWED ? null : $subscription->trial_check);
        }
        unset($data['trial_allowed']);
        $subscription->update($data);

        return back()->with('success', 'Subscription saved.');
    }

    public function issueInvoice(Subscription $subscription, SubscriptionService $billing): RedirectResponse
    {
        $invoice = $billing->issueInvoice($subscription);

        return back()->with($invoice ? 'success' : 'error', $invoice
            ? 'Invoice '.$invoice->invoice_no.' is ready.'
            : 'This plan is free, so there is nothing to invoice.');
    }
}
