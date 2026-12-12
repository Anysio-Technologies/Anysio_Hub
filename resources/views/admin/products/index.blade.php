<x-app-layout>
    <x-ui.page-header title="Products & plans" subtitle="The products shown on the Anysio site, and the plans customers can subscribe to.">
        <x-slot name="actions">
            <a href="{{ route('admin.products.create') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700">Add product</a>
        </x-slot>
    </x-ui.page-header>

    <x-ui.table :headers="['Product', 'Key', 'Status', 'Connected', 'Plans', 'Subscriptions']">
        @forelse ($products as $product)
            <tr class="hover:!bg-indigo-50">
                <td class="px-4 py-3"><a href="{{ route('admin.products.edit', $product) }}" class="font-medium text-indigo-600 hover:text-indigo-900">{{ $product->name }}</a></td>
                <td class="px-4 py-3 font-mono text-xs text-gray-700">{{ $product->key }}</td>
                <td class="px-4 py-3"><x-ui.badge :status="$product->status" /></td>
                <td class="px-4 py-3 text-gray-700">{{ $product->oauth_client_id ? 'Yes' : 'Not yet' }}</td>
                <td class="px-4 py-3 text-gray-700">{{ $product->plans_count }}</td>
                <td class="px-4 py-3 text-gray-700">{{ $product->subscriptions_count }}</td>
            </tr>
        @empty
            <x-ui.empty-row colspan="6" message="No products yet." />
        @endforelse
    </x-ui.table>
</x-app-layout>
