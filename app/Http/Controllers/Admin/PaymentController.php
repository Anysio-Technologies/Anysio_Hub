<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Services\ReceiptCheck;
use App\Services\ReceiptReader;
use App\Services\SubscriptionService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(private readonly SubscriptionService $billing) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', SubscriptionPayment::STATUS_PENDING);
        $payments = SubscriptionPayment::with(['invoice.subscription.product', 'payer', 'reviewer'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()->paginate(25)->withQueryString();

        $receipt = app(ReceiptCheck::class);
        $checks = $payments->getCollection()->mapWithKeys(fn ($payment) => [$payment->id => $receipt->for($payment)]);
        $ready = $checks->filter(fn ($list) => $receipt->passes($list))->keys()->all();

        // Without Smart Receipt the column is left out, unless some of these payments were read before.
        $showChecks = app(ReceiptReader::class)->enabled() || $checks->filter()->isNotEmpty();

        return view('admin.payments.index', compact('payments', 'status', 'checks', 'ready', 'showChecks'));
    }

    public function proof(SubscriptionPayment $payment): StreamedResponse
    {
        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path);
    }

    public function approve(Request $request, SubscriptionPayment $payment): RedirectResponse
    {
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:0.01']]);
        $this->billing->approvePayment($payment, $request->user(), Money::toSen($data['amount']));

        return back()->with('success', 'Payment approved. The subscription is updated.');
    }

    public function reject(Request $request, SubscriptionPayment $payment): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->billing->rejectPayment($payment, $request->user(), $data['reason']);

        return back()->with('success', 'Payment rejected.');
    }

    public function record(Request $request, SubscriptionInvoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(['bank_transfer', 'cash', 'cheque', 'online', 'other'])],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);
        $this->billing->recordPayment($invoice, $request->user(), Money::toSen($data['amount']), $data['method'], $data['reference'] ?? null);

        return back()->with('success', 'Payment recorded.');
    }

    public function void(SubscriptionInvoice $invoice): RedirectResponse
    {
        $this->billing->voidInvoice($invoice);

        return back()->with('success', 'Invoice voided.');
    }
}
