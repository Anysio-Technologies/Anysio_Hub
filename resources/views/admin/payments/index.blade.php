@php use App\Support\Money; @endphp
<x-app-layout>
    <x-ui.page-header title="Payments" subtitle="Check bank transfers customers reported, then approve or reject them. {{ $showChecks ? 'Smart Receipt reads each receipt and checks it for you; you still decide.' : '' }}" />

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach (['pending' => 'Waiting for review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $value => $label)
            <a href="{{ route('admin.payments.index', ['status' => $value]) }}"
               @class(['rounded-full border px-3 py-1 text-xs font-semibold uppercase',
                   'border-indigo-100 bg-indigo-50 text-indigo-700' => $status === $value,
                   'border-gray-200 bg-white text-gray-600 hover:bg-gray-50' => $status !== $value])>{{ $label }}</a>
        @endforeach
    </div>

    <x-ui.table :headers="$showChecks ? ['Submitted', 'Account', 'Invoice', 'Amount', 'Reference', 'Smart Receipt check', 'Status', ''] : ['Submitted', 'Account', 'Invoice', 'Amount', 'Reference', 'Status', '']">
        @forelse ($payments as $payment)
            <tr class="align-top hover:!bg-indigo-50">
                <td class="px-4 py-3 text-gray-700">{{ $payment->created_at->format('d/m/Y') }}</td>
                <td class="px-4 py-3 text-gray-700">{{ $payment->payer->name }}<p class="text-xs text-gray-500">{{ $payment->payer->email }}</p></td>
                <td class="px-4 py-3"><a href="{{ route('billing.invoices.show', $payment->invoice) }}" class="text-indigo-600 hover:text-indigo-900">{{ $payment->invoice->invoice_no }}</a>
                    <p class="text-xs text-gray-500">{{ $payment->invoice->subscription->product->name }}</p></td>
                <td class="px-4 py-3 text-gray-700">{{ Money::format($payment->amount) }}</td>
                <td class="px-4 py-3 text-gray-700">{{ $payment->reference ?? '-' }}
                    @if ($payment->proof_path)<a href="{{ route('admin.payments.proof', $payment) }}" target="_blank" rel="noopener" class="block text-xs font-semibold text-indigo-600 hover:text-indigo-900">View receipt</a>@endif</td>
                @if ($showChecks)
                <td class="px-4 py-3 text-xs">
                    @php $list = $checks[$payment->id] ?? null; $printed = $payment->receipt_reading['printed'] ?? null; @endphp
                    @if ($list === null)
                        <span class="text-gray-400">{{ $payment->proof_path ? 'Not read' : '-' }}</span>
                    @else
                        <div class="mb-1.5 flex items-center gap-1.5">
                            <span class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-indigo-700 ring-1 ring-indigo-100"><x-ui.sparkles class="h-3 w-3" /> Read</span>
                            @if ($printed)
                                <span class="text-gray-500"><span class="font-semibold text-slate-900">{{ $printed['amount'] ?: '?' }}</span> · {{ ($payment->receipt_reading['date'] ?? null) ? \Illuminate\Support\Carbon::parse($payment->receipt_reading['date'])->format('d/m/Y') : ($printed['date'] ?: '?') }}</span>
                            @endif
                        </div>
                        <ul class="space-y-0.5">
                            @foreach ($list as $check)
                                <li @class(['flex items-start gap-1.5', 'text-emerald-700' => $check['ok'], 'font-semibold text-amber-700' => ! $check['ok']])>
                                    @if ($check['ok'])
                                        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg>
                                    @else
                                        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M12 8v5M12 17h.01"/><circle cx="12" cy="12" r="9"/></svg>
                                    @endif
                                    <span>{{ $check['text'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                        @if (in_array($payment->id, $ready, true) && $payment->status === 'pending')
                            <p class="mt-2 inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-emerald-800">
                                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg> Ready to approve
                            </p>
                        @endif
                    @endif
                </td>
                @endif
                <td class="px-4 py-3"><x-ui.badge :status="$payment->status" />
                    @if ($payment->reviewer)<p class="mt-1 text-xs text-gray-500">by {{ $payment->reviewer->name }}</p>@endif</td>
                <td class="px-4 py-3">
                    @if ($payment->status === 'pending')
                        <div class="flex flex-col gap-2" x-data="{ rejecting: false }">
                            <x-form.form method="POST" :action="route('admin.payments.approve', $payment)" :autofocus="false" class="flex items-center gap-2">
                                <x-form.text-input name="amount" type="number" step="0.01" min="0.01" class="!w-28" :value="$payment->amount / 100" aria-label="Amount received (RM)" />
                                <x-form.primary-button size="sm" loading="loading">Approve</x-form.primary-button>
                            </x-form.form>
                            <button type="button" class="self-start text-xs font-semibold uppercase text-red-600 hover:text-red-800" @click="rejecting = !rejecting">Reject</button>
                            <x-form.form x-show="rejecting" x-cloak method="POST" :action="route('admin.payments.reject', $payment)" :autofocus="false" class="flex items-center gap-2">
                                <x-form.text-input name="reason" placeholder="Reason shown to the customer" required />
                                <x-form.primary-button size="sm" variant="danger" loading="loading">Reject</x-form.primary-button>
                            </x-form.form>
                        </div>
                    @endif
                </td>
            </tr>
        @empty
            <x-ui.empty-row :colspan="$showChecks ? 8 : 7" message="Nothing here." />
        @endforelse
    </x-ui.table>
    <div class="mt-4">{{ $payments->links() }}</div>
</x-app-layout>
