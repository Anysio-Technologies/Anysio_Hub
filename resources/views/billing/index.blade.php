@php use App\Support\Money; @endphp
<x-app-layout>
    <x-ui.page-header title="Billing" subtitle="Your Anysio subscriptions and invoices." />

    <h2 class="mb-3 text-sm font-bold uppercase tracking-wider text-slate-900">Subscriptions</h2>
    <x-ui.table :headers="['Product', 'Plan', 'Status', 'Paid until']" class="mb-8">
        @forelse ($subscriptions as $subscription)
            <tr class="hover:!bg-indigo-50">
                <td class="px-4 py-3 font-medium text-gray-900">{{ $subscription->product->name }}</td>
                <td class="px-4 py-3 text-gray-700">
                    {{ $subscription->plan?->name ?? '-' }}
                    @if ($subscription->plan && ! $subscription->plan->isFree())
                        <span class="text-gray-500">· {{ Money::format($subscription->plan->price) }} / {{ $subscription->plan->price_mode === 'yearly' ? 'year' : 'month' }}</span>
                    @endif
                </td>
                <td class="px-4 py-3"><x-ui.badge :status="$subscription->grantsAccess() ? 'active' : $subscription->status" /></td>
                <td class="px-4 py-3 text-gray-700">{{ $subscription->end_date?->format('d/m/Y') ?? 'No end date' }}</td>
            </tr>
        @empty
            <x-ui.empty-row colspan="4" message="You have no subscriptions yet. Ask Anysio for a plan code to get started." />
        @endforelse
    </x-ui.table>

    <h2 class="mb-3 text-sm font-bold uppercase tracking-wider text-slate-900">Invoices</h2>
    <x-ui.table :headers="['Invoice no.', 'Description', 'Due date', 'Amount', 'Balance', 'Status', '']">
        @forelse ($invoices as $invoice)
            <tr class="hover:!bg-indigo-50">
                <td class="px-4 py-3 font-medium text-gray-900">{{ $invoice->invoice_no }}</td>
                <td class="px-4 py-3 text-gray-700">{{ $invoice->description }}</td>
                <td class="px-4 py-3 text-gray-700">{{ $invoice->due_date?->format('d/m/Y') ?? '-' }}</td>
                <td class="px-4 py-3 text-gray-700">{{ Money::format($invoice->total_amount) }}</td>
                <td class="px-4 py-3 text-gray-700">{{ Money::format($invoice->amount_balance) }}</td>
                <td class="px-4 py-3"><x-ui.badge :status="$invoice->status" /></td>
                <td class="px-4 py-3 text-right">
                    <a href="{{ route('billing.invoices.show', $invoice) }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-900">{{ $invoice->isOpen() ? 'View and pay' : 'View' }}</a>
                </td>
            </tr>
        @empty
            <x-ui.empty-row colspan="7" message="No invoices yet." />
        @endforelse
    </x-ui.table>
    <div class="mt-4">{{ $invoices->links() }}</div>
</x-app-layout>
