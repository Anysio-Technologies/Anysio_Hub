<?php

namespace App\Http\Controllers;

use App\Jobs\ReadPaymentReceipt;
use App\Models\SubscriptionInvoice;
use App\Services\ReceiptReader;
use App\Services\SubscriptionService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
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
            'readsReceipts' => app(ReceiptReader::class)->enabled(),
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

        $payment = $subscriptions->submitPayment($invoice, $request->user(), [
            'reference' => $data['reference'],
            'remarks' => $data['remarks'] ?? null,
            'proof_path' => $request->file('proof')->store('payment-proofs/'.$invoice->id, 'local'),
        ]);

        // The page usually read this receipt already; otherwise read it in the background for the admin.
        $reading = Cache::pull($this->readingKey($request, $request->file('proof')));
        if ($reading !== null) {
            $payment->saveReceiptReading($reading);
        } elseif (app(ReceiptReader::class)->enabled()) {
            ReadPaymentReceipt::dispatch($payment->id);
        }

        return back()->with('success', 'Thank you. We will confirm your payment within 1 working day.');
    }

    /**
     * Read a receipt as soon as the customer picks it, so the form can show what it says before they submit.
     * The reading is kept for this file until it is submitted, so it is paid for once.
     */
    public function readReceipt(Request $request, SubscriptionInvoice $invoice, ReceiptReader $reader): JsonResponse
    {
        Gate::authorize('pay', $invoice);
        $request->validate(['proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120']]);
        $file = $request->file('proof');

        $reading = $reader->read($file->get(), $file->extension());
        if ($reading === null) {
            return response()->json(['read' => false]);
        }
        Cache::put($this->readingKey($request, $file), $reading, now()->addHours(2));

        $printed = $reading['printed'];
        $amount = $reading['amount_sen'];

        return response()->json([
            'read' => true,
            'is_receipt' => $printed['is_payment_receipt'],
            'amount' => $printed['amount'],
            'date' => $reading['date'] ? date('d/m/Y', strtotime($reading['date'])) : $printed['date'],
            'status' => $printed['status'],
            'successful' => $reading['successful'],
            'reference' => $printed['reference'],
            'amount_matches' => $amount === $invoice->amount_balance,
            'amount_note' => $amount !== null && $amount !== $invoice->amount_balance
                ? 'The receipt shows '.Money::format($amount).', but the balance is '.Money::format($invoice->amount_balance).'.'
                : null,
        ]);
    }

    private function readingKey(Request $request, UploadedFile $file): string
    {
        return 'receipt-reading:'.$request->user()->id.':'.hash_file('sha256', $file->getRealPath());
    }
}
