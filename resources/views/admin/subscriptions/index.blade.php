<x-app-layout>
    <x-ui.page-header title="Subscriptions" subtitle="Who subscribes to which product, and until when." />
    <x-ui.search :action="route('admin.subscriptions.index')" :value="$search" :statuses="['' => 'All', 'active' => 'Active', 'pending' => 'Pending', 'cancelled' => 'Cancelled']" />

    <x-ui.table :headers="['Account', 'Product', 'Plan', 'Type', 'Status', 'Paid until']">
        @forelse ($subscriptions as $subscription)
            <tr class="hover:!bg-indigo-50">
                <td class="px-4 py-3">
                    <a href="{{ route('admin.subscriptions.edit', $subscription) }}" class="font-medium text-indigo-600 hover:text-indigo-900">{{ $subscription->user->name }}</a>
                    <p class="text-xs text-gray-500">{{ $subscription->user->email }}</p>
                </td>
                <td class="px-4 py-3 text-gray-700">{{ $subscription->product->name }}@if ($subscription->label)<p class="text-xs text-gray-500">{{ $subscription->label }}</p>@endif</td>
                <td class="px-4 py-3 text-gray-700">{{ $subscription->plan?->name ?? '-' }}@if ($subscription->isTrialing())<p class="text-xs text-emerald-700">Free until {{ $subscription->trial_ends_at?->format('d/m/Y') }}</p>@endif @if ($subscription->isTrialRefused())<p class="text-xs text-amber-700">Repeated free month stopped</p>@endif</td>
                <td class="px-4 py-3 text-gray-700">{{ config('hub.product_roles.'.$subscription->product->key.'.'.$subscription->account_role, $subscription->account_role ?? '-') }}</td>
                <td class="px-4 py-3"><x-ui.badge :status="$subscription->status" /></td>
                <td class="px-4 py-3 text-gray-700">{{ $subscription->end_date?->format('d/m/Y') ?? 'No end date' }}</td>
            </tr>
        @empty
            <x-ui.empty-row colspan="6" message="No subscriptions match your search." />
        @endforelse
    </x-ui.table>
    <div class="mt-4">{{ $subscriptions->links() }}</div>
</x-app-layout>
