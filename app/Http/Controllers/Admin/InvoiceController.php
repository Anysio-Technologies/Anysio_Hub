<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\DocumentRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Every account's subscription invoices, for platform admins. Looks and works like
 * Billing -> Invoices in Anysio PMS (same table, windows and actions).
 */
class InvoiceController extends Controller
{
    private const SORTS = ['inv_asc', 'inv_desc', 't_asc', 't_desc', 's_asc', 's_desc'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(self::SORTS)],
        ]);
        $search = trim($filters['search'] ?? '');
        [$field, $direction] = explode('_', $filters['sort'] ?? 'created_desc');

        $invoices = SubscriptionInvoice::query()
            ->with(['user', 'subscription.plan', 'subscription.product', 'payments' => fn ($q) => $q->oldest()->orderBy('id')])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('invoice_no', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))))
            ->when($field === 'inv', fn ($q) => $q->orderBy('invoice_no', $direction))
            ->when($field === 't', fn ($q) => $q->orderBy(User::select('name')->whereColumn('users.id', 'subscription_invoices.user_id'), $direction))
            ->when($field === 's', fn ($q) => $q->orderBy('status', $direction))
            ->latest()->orderByDesc('id')
            ->paginate(10)->withQueryString();

        return view('admin.invoices.index', [
            'invoices' => $invoices,
            'rows' => $invoices->getCollection()->map(fn (SubscriptionInvoice $invoice) => $this->row($invoice)),
        ]);
    }

    /** The statement window: every invoice and payment, latest first, as in PMS View Statement. */
    public function statement(): JsonResponse
    {
        $invoices = SubscriptionInvoice::with(['user', 'subscription.plan', 'payments' => fn ($q) => $q->oldest()->orderBy('id')])->get();
        $entries = new Collection;
        foreach ($invoices as $invoice) {
            $entries->push(['kind' => 'invoice', 'sort' => $invoice->created_at, 'date' => $invoice->created_at, 'invoice' => $invoice]);
            foreach ($invoice->receiptNumbers() as $paymentId => $receiptNo) {
                $payment = $invoice->payments->firstWhere('id', $paymentId);
                $date = $payment->payment_date ?? $payment->reviewed_at ?? $payment->created_at;
                $entries->push(['kind' => 'payment', 'sort' => $payment->reviewed_at ?? $payment->created_at, 'date' => $date,
                    'invoice' => $invoice, 'payment' => $payment, 'receipt_no' => $receiptNo]);
            }
        }

        return response()->json(['html' => view('admin.invoices.statement', [
            'entries' => $entries->sortByDesc('sort')->values(),
            // One total per currency: invoices in different currencies can't be added up.
            'outstanding' => $invoices->whereIn('status', SubscriptionInvoice::OPEN_STATUSES)->groupBy('currency')
                ->map(fn ($open, $currency) => Money::format((int) $open->sum('amount_balance'), $currency))->values()->all(),
        ])->render()]);
    }

    /** The invoice in the product's invoice layout: JSON for the preview window, or a full page. */
    public function document(Request $request, SubscriptionInvoice $invoice, DocumentRenderer $renderer): View|RedirectResponse|JsonResponse
    {
        $invoice->load(['user', 'subscription.plan', 'subscription.product', 'documentTemplate']);
        $template = $renderer->invoiceTemplate($invoice);
        $title = 'Invoice: '.$invoice->invoice_no;
        if ($request->wantsJson()) {
            return $template
                ? response()->json(['title' => $title, 'content' => $renderer->invoice($invoice, $template)])
                : response()->json(['message' => 'Anysio PMS has not sent its invoice template yet. In PMS, run php artisan hub:push-templates, then try again.'], 404);
        }
        if (! $template) {
            return redirect()->route('admin.invoices.index', ['search' => $invoice->invoice_no])
                ->with('error', 'Anysio PMS has not sent its invoice template yet. In PMS, run php artisan hub:push-templates, then try again.');
        }

        return view('admin.documents.show', ['title' => $title, 'html' => $renderer->invoice($invoice, $template)]);
    }

    /** Everything one table row and its windows need. */
    private function row(SubscriptionInvoice $invoice): array
    {
        $receiptNumbers = $invoice->receiptNumbers();
        $pending = $invoice->payments->firstWhere('status', SubscriptionPayment::STATUS_PENDING);
        $proof = fn (SubscriptionPayment $payment) => [
            'id' => $payment->id,
            'url' => route('admin.payments.proof', $payment),
            'is_pdf' => strtolower(pathinfo((string) $payment->proof_path, PATHINFO_EXTENSION)) === 'pdf',
            'date' => $payment->created_at?->format('d/m/Y') ?? '?',
            'user' => $invoice->user?->name ?? 'N/A',
            'status' => $payment->status,
        ];

        return [
            'id' => $invoice->id,
            'invoice_no' => $invoice->invoice_no,
            'description' => $invoice->description ?: 'Subscription',
            'document_url' => route('admin.invoices.document', $invoice),
            'receipts' => collect($receiptNumbers)->map(fn ($receiptNo, $paymentId) => [
                'id' => $paymentId, 'receipt_no' => $receiptNo, 'document_url' => route('admin.payments.receipt', $paymentId),
            ])->values()->all(),
            'payment_proofs' => $invoice->payments->filter(fn ($payment) => filled($payment->proof_path))->map($proof)->values()->all(),
            'pending_proof' => $pending ? $proof($pending) + [
                'payment_id' => $pending->id,
                'reference' => $pending->reference,
                'amount' => (string) Money::toUnits($pending->amount, $invoice->currency),
                'reject_url' => route('admin.payments.reject', $pending),
            ] : null,
            'user' => [
                'name' => $invoice->user?->name ?? 'N/A',
                'email' => $invoice->user?->email,
                'url' => $invoice->subscription_id ? route('admin.subscriptions.edit', $invoice->subscription_id) : null,
                'context' => collect([$invoice->subscription?->product?->name, $invoice->subscription?->plan?->name])->filter()->join(' · '),
            ],
            'period' => $invoice->period?->format('m/Y') ?? '—',
            'due_date' => $invoice->due_date?->format('d/m/Y') ?? '—',
            'currency' => $invoice->currency,
            'currency_prefix' => Money::prefix($invoice->currency),
            'amount_step' => Money::decimals($invoice->currency) === 0 ? '1' : '0.01',
            'total_amount' => $this->amount($invoice->total_amount, $invoice->currency),
            'amount_paid' => $this->amount($invoice->amount_paid, $invoice->currency),
            'amount_balance' => $this->amount($invoice->amount_balance, $invoice->currency),
            'balance_raw' => (string) Money::toUnits($invoice->amount_balance, $invoice->currency),
            'status' => $invoice->status,
            'can_record' => $invoice->isOpen() && $invoice->amount_balance > 0,
            'can_void' => $invoice->status !== SubscriptionInvoice::STATUS_VOID,
            'payment_url' => route('admin.invoices.payments.store', $invoice),
            'void_url' => route('admin.invoices.void', $invoice),
            'remarks' => $invoice->remarks ?: 'Invoice for: '.($invoice->description ?: 'Subscription'),
        ];
    }

    /** @return array<string, string> */
    public static function paymentMethods(): array
    {
        return PaymentMethod::options();
    }

    /** "1,234.00" (no prefix) in the currency's own decimals. */
    private function amount(int $amount, string $currency): string
    {
        return number_format(Money::toUnits($amount, $currency), Money::decimals($currency));
    }
}
