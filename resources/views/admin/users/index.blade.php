<x-app-layout>
    <x-ui.page-header title="Users" subtitle="Every Anysio account, across all products.">
        <x-slot name="actions">
            <a href="{{ route('admin.users.create') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700">Add user</a>
        </x-slot>
    </x-ui.page-header>
    <x-ui.search :action="route('admin.users.index')" :value="$search" :statuses="['' => 'All', 'active' => 'Active', 'inactive' => 'Inactive']" />

    <x-ui.table :headers="['Name', 'Email', 'Status', 'Email verified', 'Subscriptions', 'Joined']">
        @forelse ($users as $user)
            <tr class="hover:!bg-indigo-50">
                <td class="px-4 py-3"><a href="{{ route('admin.users.show', $user) }}" class="font-medium text-indigo-600 hover:text-indigo-900">{{ $user->name }}</a>
                    @if ($user->is_platform_admin)<span class="ms-1 text-xs font-semibold uppercase text-indigo-700">Admin</span>@endif</td>
                <td class="px-4 py-3 text-gray-700">{{ $user->email }}</td>
                <td class="px-4 py-3"><x-ui.badge :status="$user->status" /></td>
                <td class="px-4 py-3 text-gray-700">{{ $user->email_verified_at?->format('d/m/Y') ?? 'Not yet' }}</td>
                <td class="px-4 py-3 text-gray-700">{{ $user->subscriptions_count }}</td>
                <td class="px-4 py-3 text-gray-700">{{ $user->created_at->format('d/m/Y') }}</td>
            </tr>
        @empty
            <x-ui.empty-row colspan="6" message="No accounts match your search." />
        @endforelse
    </x-ui.table>
    <div class="mt-4">{{ $users->links() }}</div>
</x-app-layout>
