<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionInvoice;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('billing.index', [
            'subscriptions' => $user->subscriptions()->with(['plan', 'product'])->get(),
            'invoices' => $user->subscriptionInvoices()->with('subscription.product')->latest()->paginate(15),
        ]);
    }

    public function show(SubscriptionInvoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        return view('billing.invoice', [
            'invoice' => $invoice->load(['subscription.product', 'subscription.plan', 'payments']),
            'organisation' => $invoice->user->ownedOrganisation(),
            'bank' => config('hub.billing'),
        ]);
    }

    public function pay(Request $request, SubscriptionInvoice $invoice, SubscriptionService $subscriptions): RedirectResponse
    {
        Gate::authorize('pay', $invoice);
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:100'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        if ($invoice->payments()->where('status', 'pending')->exists()) {
            return back()->with('error', 'A payment for this invoice is already waiting for review.');
        }

        $subscriptions->submitPayment($invoice, $request->user(), [
            'reference' => $data['reference'],
            'remarks' => $data['remarks'] ?? null,
            'proof_path' => $request->file('proof')->store('payment-proofs/'.$invoice->id, 'local'),
        ]);

        return back()->with('success', 'Thank you. We will confirm your payment within 1 working day.');
    }
}
