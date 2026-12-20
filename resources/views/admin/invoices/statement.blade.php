{{-- View Statement window body, as in Anysio PMS (components/invoice-statement there). --}}
@php use App\Enums\PaymentMethod; @endphp
<section class="bg-white overflow-hidden">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-3">
        <div class="rounded-lg bg-slate-50 border border-gray-100 px-4 py-3">
            <div class="text-xs text-slate-500">Outstanding invoice balance</div>
            <div class="text-xl font-semibold text-slate-900 tabular-nums mt-1">{{ $outstanding === [] ? \App\Support\Money::format(0) : implode(' + ', $outstanding) }}</div>
            <div class="text-xs text-slate-500 mt-1">Current unpaid balance, excluding voided invoices</div>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm text-left divide-y divide-gray-200">
            <caption class="text-left text-xs text-slate-500 pb-3">Latest recorded activity first. Payment rows show the payment date. Expand a row for details.</caption>
            <thead class="bg-gray-50 text-xs uppercase text-slate-600">
                <tr>
                    <th scope="col" class="px-4 py-3">Date</th>
                    <th scope="col" class="px-4 py-3">Account / Plan</th>
                    <th scope="col" class="px-4 py-3">Document / Description</th>
                    <th scope="col" class="px-4 py-3 text-right">Charges</th>
                    <th scope="col" class="px-4 py-3 text-right">Payment applied</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($entries as $entry)
                    @php
                        $invoice = $entry['invoice'];
                        $payment = $entry['payment'] ?? null;
                        $isPayment = $entry['kind'] === 'payment';
                        $isVoid = ! $isPayment && $invoice->status === 'void';
                        $amount = \App\Support\Money::format($isPayment ? $payment->amount : $invoice->total_amount, $invoice->currency);
                        $status = $isPayment ? 'recorded' : $invoice->status;
                        $detailId = 'statement-detail-'.$loop->index;
                    @endphp
                    <tr class="align-top cursor-pointer hover:!bg-indigo-50 transition-colors duration-150" data-statement-event="{{ $loop->index }}">
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="flex items-start gap-2">
                                <button type="button" data-statement-toggle aria-expanded="false" aria-controls="{{ $detailId }}"
                                    aria-label="Toggle details for {{ $isPayment ? $entry['receipt_no'] : $invoice->invoice_no }}"
                                    class="group inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-gray-500 hover:text-gray-700 hover:bg-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                                    <svg class="fill-current h-4 w-4 transition-transform duration-300 ease-in-out motion-reduce:transition-none group-aria-expanded:rotate-90" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M6 4L14 10L6 16Z" /></svg>
                                </button>
                                <div class="pt-1"><div>{{ $entry['date']?->format('d/m/Y') ?? '—' }}</div><div class="text-xs text-slate-500">{{ $isPayment && $payment->payment_date ? 'Payment date' : 'Recorded date' }}</div></div>
                            </div>
                        </td>
                        <td class="px-4 py-3"><div class="font-medium">{{ $invoice->user?->name ?? 'N/A' }}</div><div class="text-xs text-slate-500">{{ $invoice->subscription?->plan?->name ?? 'Subscription' }}</div></td>
                        <td class="px-4 py-3 min-w-[220px]">
                            <div class="font-medium text-slate-900">
                                @if($isPayment){{ $entry['receipt_no'] }} <span class="text-slate-400">&rarr;</span> {{ $invoice->invoice_no }}@else{{ $invoice->invoice_no }}@endif
                            </div>
                            <div class="text-xs text-slate-600 mt-1">{{ $isPayment ? 'Invoice payment applied' : 'Invoice issued' }}@if($isPayment) &middot; {{ PaymentMethod::display($payment->method) }}@endif</div>
                            <div class="text-xs text-slate-500 mt-1 break-words">{{ $invoice->description }}@if($invoice->period) &middot; {{ $invoice->period->format('M Y') }}@endif</div>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                            @if(! $isPayment)
                                <span @class(['font-medium', 'text-slate-400 line-through' => $isVoid, 'text-slate-900' => ! $isVoid])>{{ $amount }}</span>
                                @if($isVoid)<div class="text-xs text-slate-500 mt-1">Excluded</div>@endif
                            @else
                                <span class="text-slate-400">&mdash;</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                            @if($isPayment)<span class="font-medium text-green-700">{{ $amount }}</span>@else<span class="text-slate-400">&mdash;</span>@endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span @class([
                                'px-2.5 py-0.5 rounded-full text-xs font-bold border uppercase',
                                'bg-green-100 text-green-700 border-green-200' => $status === 'paid',
                                'bg-yellow-100 text-yellow-700 border-yellow-200' => $status === 'unpaid',
                                'bg-blue-100 text-blue-700 border-blue-200' => $status === 'partial',
                                'bg-gray-100 text-gray-500 border-gray-200 line-through' => $status === 'void',
                                'bg-slate-100 text-slate-700 border-slate-200' => $status === 'recorded',
                            ])>{{ $status }}</span>
                        </td>
                    </tr>
                    <tr id="{{ $detailId }}" hidden>
                        <td colspan="6" class="px-4 py-4 bg-slate-50">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                                <div class="space-y-3 min-w-0">
                                    <h3 class="font-semibold text-slate-900">{{ $isPayment ? 'Payment details' : 'Invoice details' }}</h3>
                                    <dl class="space-y-2">
                                        <div class="flex flex-wrap justify-between gap-x-4"><dt class="text-slate-500">{{ $isPayment ? 'Applied to' : 'Invoice' }}</dt><dd class="font-medium">{{ $invoice->invoice_no }}</dd></div>
                                        @if($isPayment)
                                            <div class="flex flex-wrap justify-between gap-x-4"><dt class="text-slate-500">Receipt</dt><dd>{{ $entry['receipt_no'] }}</dd></div>
                                            <div class="flex flex-wrap justify-between gap-x-4"><dt class="text-slate-500">Payment date</dt><dd>{{ $payment->payment_date?->format('d/m/Y') ?? 'Not recorded' }}</dd></div>
                                            <div class="flex flex-wrap justify-between gap-x-4"><dt class="text-slate-500">Payment method</dt><dd>{{ PaymentMethod::display($payment->method) }}</dd></div>
                                            @if($payment->reference)<div><dt class="text-slate-500">Reference</dt><dd class="break-all">{{ $payment->reference }}</dd></div>@endif
                                            <div class="flex flex-wrap justify-between gap-x-4 border-t border-gray-200 pt-2"><dt class="text-slate-500">Amount</dt><dd class="font-semibold">{{ $amount }}</dd></div>
                                        @else
                                            @if($invoice->period)<div class="flex flex-wrap justify-between gap-x-4"><dt class="text-slate-500">Billing period</dt><dd>{{ $invoice->period->format('F Y') }}</dd></div>@endif
                                            @if($invoice->due_date)<div class="flex flex-wrap justify-between gap-x-4"><dt class="text-slate-500">Due date</dt><dd>{{ $invoice->due_date->format('d/m/Y') }}</dd></div>@endif
                                            <div class="flex flex-wrap justify-between gap-x-4 border-t border-gray-200 pt-2"><dt class="text-slate-500">Invoice amount</dt><dd class="font-semibold">{{ $amount }}</dd></div>
                                            <div class="flex flex-wrap justify-between gap-x-4"><dt class="text-slate-500">Payment applied to date</dt><dd>{{ \App\Support\Money::format($invoice->amount_paid, $invoice->currency) }}</dd></div>
                                            @if($isVoid)<div class="text-slate-500">Voided invoice. Excluded from the outstanding balance.</div>@endif
                                        @endif
                                    </dl>
                                </div>
                                @if($invoice->remarks || ($isPayment && $payment->remarks))
                                    <div class="space-y-2 min-w-0">
                                        <h3 class="font-semibold text-slate-900">Remarks</h3>
                                        <p class="text-slate-600 break-words">{{ $isPayment ? $payment->remarks : $invoice->remarks }}</p>
                                    </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">No invoices or payments yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
