<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use App\Enums\PaymentMethod;
use App\Services\DocumentRenderer;
use App\Http\Controllers\Controller;
use App\Models\PaymentDetail;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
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

        return view('admin.payments.index', compact('payments', 'status'));
    }

    public function proof(SubscriptionPayment $payment): StreamedResponse
    {
        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path);
    }

    /** A printable receipt for a payment the hub accepted. */
    public function receipt(Request $request, SubscriptionPayment $payment): View|JsonResponse
    {
        abort_unless($payment->status === SubscriptionPayment::STATUS_APPROVED, 404);
        $payment->load(['invoice.user', 'invoice.subscription.plan', 'invoice.subscription.product', 'invoice.payments', 'reviewer', 'documentTemplate']);
        $receiptNo = $payment->invoice->receiptNumbers()[$payment->id];
        $renderer = app(DocumentRenderer::class);
        $template = $renderer->receiptTemplate($payment);
        if ($request->wantsJson()) {
            return $template
                ? response()->json(['title' => 'Receipt: '.$receiptNo, 'content' => $renderer->receipt($payment, $receiptNo, $template)])
                : response()->json(['message' => 'Anysio PMS has not sent its receipt template yet. In PMS, run php artisan hub:push-templates, then try again.'], 404);
        }
        if ($template) {
            return view('admin.documents.show', ['title' => 'Receipt: '.$receiptNo, 'html' => $renderer->receipt($payment, $receiptNo, $template)]);
        }

        return view('admin.payments.receipt', [
            'payment' => $payment,
            'receiptNo' => $receiptNo,
            'organisation' => $payment->invoice->user->ownedOrganisation(),
            'bank' => PaymentDetail::current()->toPayload(),
        ]);
    }

    public function approve(Request $request, SubscriptionPayment $payment): RedirectResponse
    {
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:0.01']]);
        $this->billing->approvePayment($payment, $request->user(), Money::toMinor($data['amount'], $payment->currency));

        return back()->with('success', 'Payment approved. The subscription is updated.');
    }

    public function reject(Request $request, SubscriptionPayment $payment): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->billing->rejectPayment($payment, $request->user(), $data['reason']);

        return back()->with('success', 'Payment proof rejected. The customer can upload a new one.');
    }

    /**
     * Record Payment, as in Anysio PMS. When the customer sent a receipt that is waiting
     * for review, recording the payment approves that receipt with the details entered.
     */
    public function record(Request $request, SubscriptionInvoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'amount_paid' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'transaction_ref' => [Rule::requiredIf(fn () => PaymentMethod::tryFrom((string) $request->input('payment_method'))?->needsReference()), 'nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:500'],
            'payment_id' => ['nullable', 'string'],
        ], [], ['amount_paid' => 'amount paid', 'transaction_ref' => 'reference number']);
        $method = PaymentMethod::from($data['payment_method']);
        $reference = $method === PaymentMethod::CASH ? null : ($data['transaction_ref'] ?? null);
        $amount = Money::toMinor($data['amount_paid'], $invoice->currency);

        if (! empty($data['payment_id'])) {
            $payment = $invoice->payments()->whereKey($data['payment_id'])->where('status', SubscriptionPayment::STATUS_PENDING)->first();
            if (! $payment) {
                return back()->with('error', 'This receipt was already reviewed. Refresh the page and try again.');
            }
            $this->billing->approvePayment($payment, $request->user(), $amount, [
                'method' => $method->value, 'reference' => $reference, 'payment_date' => $data['payment_date'], 'remarks' => $data['remarks'] ?? null,
            ]);
        } else {
            $this->billing->recordPayment($invoice, $request->user(), $amount, $method->value, $reference, $data['payment_date'], $data['remarks'] ?? null);
        }

        return back()->with('success', 'Payment recorded for invoice '.$invoice->invoice_no.'.');
    }

    public function void(Request $request, SubscriptionInvoice $invoice): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], [], ['reason' => 'reason for voiding']);
        $this->billing->voidInvoice($invoice, $request->user(), $data['reason']);

        return back()->with('success', 'Invoice '.$invoice->invoice_no.' voided.');
    }
}
