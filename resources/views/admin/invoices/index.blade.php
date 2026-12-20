{{-- Admin -> Invoices: the same page as Billing -> Invoices in Anysio PMS (table, windows, actions),
     for the subscription invoices of every account. --}}
@php
    $oldModal = old('modal');
    $oldInvoice = $oldModal ? $rows->firstWhere('id', old('invoice_id')) : null;
@endphp
@push('head')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
@endpush
<x-app-layout>
    <div x-data="{
            openPayment: false, submittingPayment: false, paymentData: null,
            method: 'Cash', paymentDate: @js(today()->toDateString()), amountPaid: '', transactionRef: '', remarks: '',
            openVoid: false, voidData: null, voidReason: '', submittingVoid: false,
            openReject: false, rejectData: null, rejectReason: '', submittingReject: false,
            shakePayment: false, shakeVoid: false, shakeReject: false,
            refMethods: ['Cheque', 'Bank Transfer', 'e-Wallet / Digital Wallet', 'Digital Bank', 'Credit Card', 'Debit Card'],
            recordPayment(invoice, old = null) {
                this.paymentData = invoice;
                const proof = invoice.pending_proof;
                this.method = old?.payment_method || (proof ? 'Bank Transfer' : 'Cash');
                this.amountPaid = old?.amount_paid || (proof ? proof.amount : invoice.balance_raw);
                this.paymentDate = old?.payment_date || @js(today()->toDateString());
                this.transactionRef = old?.transaction_ref || (proof?.reference || '');
                this.remarks = old?.remarks || '';
                this.submittingPayment = false;
                this.openPayment = true;
            },
            voidInvoice(invoice, old = null) { this.voidData = invoice; this.voidReason = old?.reason || ''; this.submittingVoid = false; this.openVoid = true; },
            rejectProof(invoice, old = null) { this.rejectData = invoice; this.rejectReason = old?.reason || ''; this.submittingReject = false; this.openReject = true; },
            shakeIt(flag) { this[flag] = true; setTimeout(() => this[flag] = false, 400); },
        }"
        x-init="
            @if($oldInvoice && $oldModal === 'payment') recordPayment(@js($oldInvoice), @js(old()));
            @elseif($oldInvoice && $oldModal === 'void') voidInvoice(@js($oldInvoice), @js(old()));
            @elseif($oldInvoice && $oldModal === 'reject') rejectProof(@js($oldInvoice), @js(old()));
            @endif
        "
        @pageshow.window="submittingPayment = false; submittingVoid = false; submittingReject = false"
        class="-mx-4 -my-8 sm:-mx-6 lg:-mx-8 py-12 bg-gray-50 min-h-screen font-sans text-slate-900">
        <div class="max-w-page mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Invoices</h1>
                    <p class="mt-2 text-sm text-gray-500">View and process subscription invoices and payment records.</p>
                </div>
                <button type="button" @click="$dispatch('open-statement')"
                    class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-lg text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 shadow-sm transition-all">View Statement</button>
            </div>

            <div class="bg-white rounded-xl shadow-lg overflow-hidden border border-gray-100">
                <div class="p-5 border-b border-gray-100 bg-white">
                    <div class="flex justify-end">
                        <form method="GET" action="{{ route('admin.invoices.index') }}" class="flex flex-wrap items-center gap-4">
                            @if(request('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}">@endif
                            <div class="flex items-stretch justify-between">
                                <x-table.search placeholder="Search invoices..." />
                            </div>
                        </form>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1100px] divide-y divide-gray-200 text-left">
                        <thead class="bg-gray-50">
                            <tr>
                                <x-table.th name="Invoice No" sort-field="inv" />
                                <x-table.th name="Documents" />
                                <x-table.th name="User Details" sort-field="t" />
                                <x-table.th name="Period" />
                                <x-table.th name="Due Date" />
                                <x-table.th name="Amount Details" />
                                <x-table.th name="Status" sort-field="s" />
                                <x-table.th name="Actions" />
                                <x-table.th name="Remarks" />
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($rows as $invoice)
                                <tr class="hover:!bg-indigo-50 transition-colors duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-indigo-600">
                                        <span>{{ $invoice['invoice_no'] }}</span>
                                        <span class="block mt-1 text-xs font-medium text-amber-700">Subscription</span>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex flex-col items-start gap-1.5">
                                            <button type="button" class="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-lg transition-colors"
                                                @click="$dispatch('open-document-preview', { url: @js($invoice['document_url']), title: @js('Invoice: '.$invoice['invoice_no']) })">{{ $invoice['invoice_no'] }}</button>
                                            @foreach($invoice['receipts'] as $receipt)
                                                <button type="button" class="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg transition-colors"
                                                    @click="$dispatch('open-document-preview', { url: @js($receipt['document_url']), title: @js('Receipt: '.$receipt['receipt_no']) })">{{ $receipt['receipt_no'] }}</button>
                                            @endforeach
                                            @foreach($invoice['payment_proofs'] as $proof)
                                                <button type="button" @click="$dispatch('open-proof-preview', @js($proof))"
                                                    class="inline-flex items-center px-3 py-1.5 text-xs font-semibold rounded-lg border border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100">View Payment Proof</button>
                                            @endforeach
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 text-sm">
                                        @if($invoice['user']['url'])
                                            <a href="{{ $invoice['user']['url'] }}" class="font-semibold text-indigo-600 hover:underline">{{ $invoice['user']['name'] }}</a>
                                        @else
                                            <span>{{ $invoice['user']['name'] }}</span>
                                        @endif
                                        @if($invoice['user']['email'])<div class="text-xs text-gray-500">{{ $invoice['user']['email'] }}</div>@endif
                                        @if($invoice['user']['context'])<div class="text-xs text-gray-500">{{ $invoice['user']['context'] }}</div>@endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $invoice['period'] }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $invoice['due_date'] }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <div class="space-y-1">
                                            <div class="text-gray-900 font-semibold">Total: <span class="font-normal">{{ $invoice['currency_prefix'] }}{{ $invoice['total_amount'] }}</span></div>
                                            <div class="text-emerald-600 font-medium text-xs">Paid: <span>{{ $invoice['currency_prefix'] }}{{ $invoice['amount_paid'] }}</span></div>
                                            <div class="text-red-600 font-medium text-xs">Balance: <span>{{ $invoice['currency_prefix'] }}{{ $invoice['amount_balance'] }}</span></div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <span @class([
                                            'px-2.5 py-0.5 rounded-full text-xs font-bold border uppercase',
                                            'bg-green-100 text-green-700 border-green-200' => $invoice['status'] === 'paid',
                                            'bg-yellow-100 text-yellow-700 border-yellow-200' => $invoice['status'] === 'unpaid',
                                            'bg-blue-100 text-blue-700 border-blue-200' => $invoice['status'] === 'partial',
                                            'bg-gray-100 text-gray-500 border-gray-200 line-through' => $invoice['status'] === 'void',
                                        ])>{{ $invoice['status'] }}</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                        <div class="flex flex-col gap-1.5">
                                            @if($invoice['can_record'])
                                                <button type="button" @click="recordPayment(@js($invoice))"
                                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/60 rounded-lg transition-all shadow-sm">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                                                    <span>Record Payment</span>
                                                </button>
                                            @endif
                                            @if($invoice['pending_proof'])
                                                <button type="button" @click="rejectProof(@js($invoice))"
                                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200/60 rounded-lg transition-all shadow-sm">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
                                                    <span>Reject Proof</span>
                                                </button>
                                            @endif
                                            @if($invoice['can_void'])
                                                <button type="button" @click="voidInvoice(@js($invoice))"
                                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200/60 rounded-lg transition-all shadow-sm">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                    <span>Void</span>
                                                </button>
                                            @else
                                                <span class="text-gray-400">&mdash;</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $invoice['remarks'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-6 py-12 text-center text-sm text-gray-500 italic">No invoices found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($invoices->hasPages())
                    <div class="p-4 border-t border-gray-100">{{ $invoices->links() }}</div>
                @endif
            </div>
        </div>

        {{-- Record Payment --}}
        <template x-teleport="body">
            <div x-show="openPayment" x-cloak role="dialog" aria-modal="true" aria-labelledby="record-payment-title" class="fixed inset-0 z-[90] flex items-center justify-center p-2 sm:p-4">
                <x-ui.blur-overlay show="openPayment" onClose="shakeIt('shakePayment')" zIndex="z-[90]" />
                <div x-show="openPayment" :class="{ 'animate-shake': shakePayment }" @click.stop
                    x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                    class="relative z-[91] flex max-h-[95dvh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                    <form method="POST" :action="paymentData?.payment_url" @submit="submittingPayment = true" class="flex min-h-0 flex-1 flex-col">
                        @csrf
                        <input type="hidden" name="modal" value="payment">
                        <input type="hidden" name="invoice_id" :value="paymentData?.id">
                        <input type="hidden" name="payment_id" :value="paymentData?.pending_proof?.payment_id || ''">

                        <div class="flex shrink-0 items-start justify-between gap-3 border-b border-slate-200 px-5 py-4 sm:px-6">
                            <div>
                                <h3 id="record-payment-title" class="text-lg font-bold text-slate-900">Record Payment</h3>
                                <p class="text-sm text-slate-500">Invoice <span class="font-semibold text-indigo-600" x-text="paymentData?.invoice_no"></span></p>
                            </div>
                            <button type="button" @click="openPayment = false" :disabled="submittingPayment" aria-label="Close record payment" class="rounded-full p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <div class="min-h-0 flex-1 overflow-y-auto">
                            <div class="grid grid-cols-1 lg:grid-cols-2">
                                <div class="space-y-4 bg-slate-50 p-5 sm:p-6 lg:border-r lg:border-slate-200">
                                    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                                        <div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2">
                                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Payment Breakdown</h4>
                                            <span class="text-xs text-slate-400">1 item(s)</span>
                                        </div>
                                        <div class="flex justify-between gap-3 py-1.5 text-sm">
                                            <span class="text-slate-700" x-text="paymentData?.description"></span>
                                            <span class="font-semibold text-slate-900" x-text="(paymentData?.currency_prefix || 'RM ') + (paymentData?.total_amount || '0.00')"></span>
                                        </div>
                                        <dl class="mt-3 space-y-1.5 border-t border-slate-100 pt-3 text-sm">
                                            <div class="flex justify-between"><dt class="text-slate-500">Invoice total</dt><dd class="text-slate-900" x-text="(paymentData?.currency_prefix || 'RM ') + (paymentData?.total_amount || '0.00')"></dd></div>
                                            <div class="flex justify-between"><dt class="text-slate-500">Previously paid</dt><dd class="text-emerald-600" x-text="(paymentData?.currency_prefix || 'RM ') + (paymentData?.amount_paid || '0.00')"></dd></div>
                                            <div class="flex justify-between font-semibold"><dt class="text-slate-700">Remaining invoice balance</dt><dd class="text-red-600" x-text="(paymentData?.currency_prefix || 'RM ') + (paymentData?.amount_balance || '0.00')"></dd></div>
                                        </dl>
                                    </div>

                                    {{-- The customer's payment proof beside the fields, to compare. --}}
                                    <template x-if="paymentData?.pending_proof">
                                        <div class="rounded-xl border border-amber-200 bg-white p-4 shadow-sm">
                                            <div class="mb-3 flex items-center justify-between">
                                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Customer's payment proof</h4>
                                                <span class="text-xs text-slate-400" x-text="'Sent ' + paymentData.pending_proof.date"></span>
                                            </div>
                                            <button type="button" @click="$dispatch('open-proof-preview', paymentData.pending_proof)" aria-label="Open the customer's payment proof" class="block w-full rounded-lg bg-slate-100 p-2">
                                                <template x-if="!paymentData.pending_proof.is_pdf"><img :src="paymentData.pending_proof.url" alt="Customer's payment proof" class="mx-auto max-h-96 w-auto object-contain"></template>
                                                <template x-if="paymentData.pending_proof.is_pdf"><span class="block py-8 text-sm font-semibold text-indigo-600">Open PDF</span></template>
                                            </button>
                                            <p class="mt-2 text-xs text-slate-500">Confirming approves this proof and records the payment.</p>
                                        </div>
                                    </template>
                                </div>

                                <div class="space-y-5 p-5 sm:p-6">
                                    <div>
                                        <h4 class="text-sm font-semibold text-slate-900">Payment details</h4>
                                        <p class="text-xs text-slate-500">Review the amount and payment information before confirming.</p>
                                    </div>
                                    <div class="rounded-xl border border-indigo-100 bg-indigo-50/50 p-4">
                                        <x-form.input-label for="amount_paid" value="Amount Paid (RM)" class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1" />
                                        <input id="amount_paid" type="number" name="amount_paid" :step="paymentData?.amount_step || '0.01'" :min="paymentData?.amount_step || '0.01'" :max="paymentData?.balance_raw" x-model="amountPaid" required
                                            class="block w-full rounded-xl border-gray-300 bg-white px-4 py-2.5 text-2xl font-semibold text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        <p class="mt-1 text-xs text-slate-500" x-text="'Total Invoice Balance: ' + (paymentData?.currency_prefix || 'RM ') + (paymentData?.amount_balance || '0.00')"></p>
                                    </div>

                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <x-form.input-label for="payment_date" value="Payment Date" :required="true" class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1" />
                                            <input type="text" id="payment_date" name="payment_date" x-model="paymentDate" required placeholder="DD/MM/YYYY"
                                                x-init="const fp = flatpickr($el, { dateFormat: 'Y-m-d', altInput: true, altFormat: 'd/m/Y', allowInput: true, maxDate: 'today',
                                                    altInputClass: 'h-[38px] w-full text-sm px-3 py-1.5 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm',
                                                    onChange: (dates, value) => { paymentDate = value; } });
                                                    $watch('paymentDate', value => { if (fp.input.value !== value) fp.setDate(value || null, false); });
                                                    $nextTick(() => fp.setDate(paymentDate || null, false));"
                                                class="h-[38px] w-full text-sm px-3 py-1.5 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                        </div>
                                        <div>
                                            <x-form.input-label value="Payment Method" class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1" />
                                            <x-form.input-select name="payment_method" :options="\App\Enums\PaymentMethod::options()" :value="\App\Enums\PaymentMethod::CASH->value"
                                                placeholder="Select payment method"
                                                x-effect="selectedValues = [method]"
                                                @change="if ($event.detail && $event.detail.value && $event.detail.value !== method) { method = $event.detail.value; transactionRef = ''; }" />
                                        </div>
                                    </div>

                                    <div class="space-y-3">
                                        <div x-show="method === 'Cheque'" x-cloak>
                                            <x-form.input-label value="Cheque Number" class="!text-xs !font-bold !text-indigo-600 uppercase tracking-wider mb-1" />
                                            <x-form.text-input type="text" name="transaction_ref" x-model="transactionRef" x-bind:required="method === 'Cheque'" x-bind:disabled="method !== 'Cheque'" placeholder="e.g. 123456"
                                                class="block w-full px-3.5 py-2.5 bg-white border border-indigo-200 rounded-xl text-sm shadow-sm" />
                                        </div>
                                        <div x-show="['Bank Transfer', 'e-Wallet / Digital Wallet', 'Digital Bank'].includes(method)" x-cloak>
                                            <x-form.input-label value="Reference Number (Ref ID)" class="!text-xs !font-bold !text-indigo-600 uppercase tracking-wider mb-1" />
                                            <x-form.text-input type="text" name="transaction_ref" x-model="transactionRef"
                                                x-bind:required="['Bank Transfer', 'e-Wallet / Digital Wallet', 'Digital Bank'].includes(method)"
                                                x-bind:disabled="!['Bank Transfer', 'e-Wallet / Digital Wallet', 'Digital Bank'].includes(method)"
                                                placeholder="e.g. MYR88231... or TNG-992..." class="block w-full px-3.5 py-2.5 bg-white border border-indigo-200 rounded-xl text-sm shadow-sm" />
                                        </div>
                                        <div x-show="['Credit Card', 'Debit Card'].includes(method)" x-cloak>
                                            <x-form.input-label value="Last 4 Digits / Auth Code" class="!text-xs !font-bold !text-indigo-600 uppercase tracking-wider mb-1" />
                                            <x-form.text-input type="text" name="transaction_ref" x-model="transactionRef" x-bind:required="['Credit Card', 'Debit Card'].includes(method)" x-bind:disabled="!['Credit Card', 'Debit Card'].includes(method)" placeholder="e.g. 8890"
                                                class="block w-full px-3.5 py-2.5 bg-white border border-indigo-200 rounded-xl text-sm shadow-sm" />
                                        </div>
                                        <div x-show="method === 'Cash'" x-cloak class="p-2.5 bg-amber-50 rounded-lg border border-amber-100">
                                            <p class="text-xs text-amber-700 italic flex items-center">
                                                <svg class="w-4 h-4 mr-2 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"></path></svg>
                                                No reference number required for cash payments.
                                            </p>
                                        </div>
                                    </div>

                                    <div>
                                        <x-form.input-label for="payment_remarks" value="Remarks" class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1" />
                                        <textarea id="payment_remarks" name="remarks" rows="2" x-model="remarks" maxlength="500" placeholder="Internal notes..."
                                            class="block w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 text-sm"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="px-5 py-4 sm:px-6 bg-white border-t border-slate-200 flex justify-end gap-3 shrink-0">
                            <button type="button" @click="openPayment = false" :disabled="submittingPayment"
                                class="px-5 py-2.5 border border-gray-200 text-gray-600 rounded-xl font-semibold text-sm hover:bg-slate-50 transition-colors">Cancel</button>
                            <x-form.primary-button type="submit" loading="submittingPayment" x-bind:disabled="submittingPayment"
                                class="px-5 py-2.5 bg-indigo-600 text-white rounded-xl font-semibold text-sm hover:bg-indigo-700 shadow-sm transition-all">
                                <span>Confirm Payment</span>
                            </x-form.primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        {{-- Void Invoice --}}
        <template x-teleport="body">
            <div x-show="openVoid" x-cloak role="dialog" aria-modal="true" aria-labelledby="void-invoice-title" class="fixed inset-0 z-[90] flex items-center justify-center p-4">
                <x-ui.blur-overlay show="openVoid" onClose="shakeIt('shakeVoid')" zIndex="z-[90]" />
                <div x-show="openVoid" :class="{ 'animate-shake': shakeVoid }" @click.stop class="relative z-[91] w-full max-w-md overflow-hidden rounded-[2rem] bg-white shadow-2xl">
                    <form method="POST" :action="voidData?.void_url" @submit="submittingVoid = true">
                        @csrf
                        <input type="hidden" name="modal" value="void">
                        <input type="hidden" name="invoice_id" :value="voidData?.id">
                        <div class="flex items-center justify-between px-6 pt-6">
                            <h3 id="void-invoice-title" class="text-lg font-bold text-slate-900">Void Invoice</h3>
                            <button type="button" @click="openVoid = false" :disabled="submittingVoid" aria-label="Close" class="rounded-full p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <div class="space-y-4 px-6 py-5">
                            <div class="flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                                <svg class="h-5 w-5 shrink-0 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <p>Are you sure you want to void invoice <span class="font-bold" x-text="voidData?.invoice_no"></span>? This action cannot be undone.</p>
                            </div>
                            <p x-show="voidData && voidData.amount_paid !== '0.00'" class="text-xs text-slate-500">
                                Payments already received stay recorded with their receipts, and the subscription period does not change. Arrange any refund with the customer yourself.
                            </p>
                            <div>
                                <x-form.input-label for="void_reason" value="Reason for Voiding" :required="true" />
                                <textarea id="void_reason" name="reason" rows="3" x-model="voidReason" required maxlength="500"
                                    class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                            </div>
                        </div>
                        <div class="flex justify-end gap-3 bg-gray-50 px-6 py-4">
                            <x-form.secondary-button type="button" @click="openVoid = false" x-bind:disabled="submittingVoid">Cancel</x-form.secondary-button>
                            <x-form.primary-button type="submit" variant="danger" loading="submittingVoid" x-bind:disabled="submittingVoid || !voidReason.trim()">Confirm Void</x-form.primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        {{-- Reject Proof (hub only: a wrong proof must not wait forever) --}}
        <template x-teleport="body">
            <div x-show="openReject" x-cloak role="dialog" aria-modal="true" aria-labelledby="reject-proof-title" class="fixed inset-0 z-[90] flex items-center justify-center p-4">
                <x-ui.blur-overlay show="openReject" onClose="shakeIt('shakeReject')" zIndex="z-[90]" />
                <div x-show="openReject" :class="{ 'animate-shake': shakeReject }" @click.stop class="relative z-[91] w-full max-w-md overflow-hidden rounded-[2rem] bg-white shadow-2xl">
                    <form method="POST" :action="rejectData?.pending_proof?.reject_url" @submit="submittingReject = true">
                        @csrf
                        <input type="hidden" name="modal" value="reject">
                        <input type="hidden" name="invoice_id" :value="rejectData?.id">
                        <div class="flex items-center justify-between px-6 pt-6">
                            <h3 id="reject-proof-title" class="text-lg font-bold text-slate-900">Reject Payment Proof</h3>
                            <button type="button" @click="openReject = false" :disabled="submittingReject" aria-label="Close" class="rounded-full p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <div class="space-y-4 px-6 py-5">
                            <div class="flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                                <svg class="h-5 w-5 shrink-0 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <p>Reject the payment proof for invoice <span class="font-bold" x-text="rejectData?.invoice_no"></span>? The customer sees your reason and can upload a new proof.</p>
                            </div>
                            <button type="button" @click="$dispatch('open-proof-preview', rejectData?.pending_proof)" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">View Payment Proof</button>
                            <div>
                                <x-form.input-label for="reject_reason" value="Reason for Rejecting" :required="true" />
                                <textarea id="reject_reason" name="reason" rows="3" x-model="rejectReason" required maxlength="500"
                                    class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                            </div>
                        </div>
                        <div class="flex justify-end gap-3 bg-gray-50 px-6 py-4">
                            <x-form.secondary-button type="button" @click="openReject = false" x-bind:disabled="submittingReject">Cancel</x-form.secondary-button>
                            <x-form.primary-button type="submit" variant="danger" loading="submittingReject" x-bind:disabled="submittingReject || !rejectReason.trim()">Confirm Reject</x-form.primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        {{-- View Statement --}}
        <div x-data="{
                openStatement: false, shake: false, loadingStatement: false, statementError: '',
                async load() {
                    this.openStatement = true; this.loadingStatement = true; this.statementError = '';
                    try {
                        const response = await fetch(@js(route('admin.invoices.statement')), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                        const data = await response.json().catch(() => ({}));
                        if (!response.ok) throw new Error(data.message || 'The statement could not be loaded. Please try again.');
                        this.$refs.statement.innerHTML = data.html;
                    } catch (error) {
                        this.statementError = error.message || 'The statement could not be loaded. Please try again.';
                    } finally { this.loadingStatement = false; }
                },
                toggle(event) {
                    const button = event.target.closest('[data-statement-toggle]') || event.target.closest('tr[data-statement-event]')?.querySelector('[data-statement-toggle]');
                    if (!button) return;
                    const detail = document.getElementById(button.getAttribute('aria-controls'));
                    const open = button.getAttribute('aria-expanded') !== 'true';
                    button.setAttribute('aria-expanded', open ? 'true' : 'false');
                    if (detail) detail.hidden = !open;
                }
            }" @open-statement.window="load()">
            <template x-teleport="body">
                <div x-show="openStatement" x-cloak role="dialog" aria-modal="true" aria-labelledby="statement-title" class="fixed inset-0 z-[90] flex items-center justify-center p-2 sm:p-4">
                    <x-ui.blur-overlay show="openStatement" onClose="shake = true; setTimeout(() => shake = false, 400)" zIndex="z-[90]" />
                    <div x-show="openStatement" :class="{ 'animate-shake': shake }" @click.stop class="relative z-[91] flex max-h-[95dvh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                        <div class="flex shrink-0 items-center justify-between border-b border-gray-100 px-6 py-4">
                            <h3 id="statement-title" class="text-lg font-semibold text-slate-900">Invoice Statement</h3>
                            <button type="button" @click="openStatement = false" aria-label="Close statement" class="rounded-full p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <div class="min-h-0 flex-1 overflow-y-auto px-6 py-5" @click="toggle($event)">
                            <div x-show="loadingStatement" class="space-y-3 animate-pulse" aria-label="Loading statement">
                                <div class="h-20 w-full sm:w-1/2 rounded-lg bg-slate-100"></div>
                                <div class="h-10 rounded bg-slate-100"></div><div class="h-10 rounded bg-slate-100"></div><div class="h-10 rounded bg-slate-100"></div>
                            </div>
                            <div x-show="statementError" x-cloak class="rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700" role="alert" x-text="statementError"></div>
                            <div x-ref="statement" x-show="!loadingStatement && !statementError"></div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <x-modals.document-preview />
        <x-modals.proof-preview />
    </div>
</x-app-layout>
