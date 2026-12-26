<x-app-layout>
    <x-ui.page-header :title="$user->name" :subtitle="$user->email">
        <x-slot name="actions">
            <a href="{{ route('admin.users.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-900">Back to users</a>
        </x-slot>
    </x-ui.page-header>

    @if ($created = session('new_password'))
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">Give these sign-in details to {{ $user->name }}. The password is shown only once.</p>
            <p class="mt-1">Email: <span class="font-mono">{{ $created['email'] }}</span> · Password: <span class="font-mono">{{ $created['password'] }}</span></p>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Account">
            <x-form.form method="PATCH" :action="route('admin.users.update', $user)" :autofocus="false" class="space-y-4">
                <div>
                    <x-form.input-label for="name" value="Name" :required="true" />
                    <x-form.text-input id="name" name="name" class="mt-1" :value="old('name', $user->name)" required />
                    <x-form.input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <x-form.input-label for="email" value="Email" :required="true" />
                    <x-form.text-input id="email" name="email" type="email" class="mt-1" :value="old('email', $user->email)" required />
                    <x-form.input-error :messages="$errors->get('email')" class="mt-2" />
                </div>
                <div>
                    <x-form.input-label for="status" value="Status" />
                    <select id="status" name="status" class="mt-1 h-[38px] w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="active" @selected(old('status', $user->status) === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $user->status) === 'inactive')>Inactive (cannot sign in to any product)</option>
                    </select>
                </div>
                <div>
                    @php($countries = config('product_pricing.countries', []) + ($user->country ? [$user->country => $user->country] : []))
                    <x-form.input-label for="country" value="Country" info="Decides the prices and currency this account is billed in. Set from the IP address at sign-up{{ $user->country_source === 'admin' ? '; last changed by an admin' : '' }}." />
                    <select id="country" name="country" class="mt-1 h-[38px] w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Not known</option>
                        @foreach (collect($countries)->sort() as $code => $name)
                            <option value="{{ $code }}" @selected(old('country', $user->country) === $code)>{{ $name }} ({{ $code }})</option>
                        @endforeach
                    </select>
                    <x-form.input-error :messages="$errors->get('country')" class="mt-2" />
                </div>
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="hidden" name="email_verified" value="0">
                    <x-form.checkbox name="email_verified" value="1" :checked="old('email_verified', $user->email_verified_at !== null)" />
                    Email verified
                </label>
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="hidden" name="is_platform_admin" value="0">
                    <x-form.checkbox name="is_platform_admin" value="1" :checked="old('is_platform_admin', $user->is_platform_admin)" />
                    Anysio platform admin
                </label>
                <div class="flex justify-end">
                    <x-form.primary-button loading="loading">Save</x-form.primary-button>
                </div>
            </x-form.form>
            <form method="POST" action="{{ route('admin.users.password-link', $user) }}" class="mt-4 border-t border-gray-100 pt-4">
                @csrf
                <p class="mb-2 text-sm text-gray-600">{{ $user->hasPassword() ? 'Send a link to choose a new password.' : 'This person has not set a password yet.' }}</p>
                <x-form.secondary-button type="submit">Email password link</x-form.secondary-button>
            </form>
        </x-ui.card>

        <div class="space-y-6">
            <x-ui.card title="Subscriptions">
                <ul class="divide-y divide-gray-100 text-sm">
                    @forelse ($user->subscriptions as $subscription)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <a href="{{ route('admin.subscriptions.edit', $subscription) }}" class="font-medium text-indigo-600 hover:text-indigo-900">{{ $subscription->product->name }} · {{ $subscription->plan?->name ?? 'No plan' }}@if ($subscription->label)<span class="block text-xs font-normal text-gray-500">{{ $subscription->label }}</span>@endif</a>
                            <span class="flex items-center gap-3">
                                @if ($url = $subscription->productAdminUrl())
                                    <a href="{{ $url }}" target="_blank" rel="noopener" class="text-xs font-semibold uppercase text-indigo-600 hover:text-indigo-900">Manage</a>
                                @endif
                                <x-ui.badge :status="$subscription->grantsAccess() ? 'active' : $subscription->status" />
                            </span>
                        </li>
                    @empty
                        <li class="py-2 text-gray-500">No subscriptions.</li>
                    @endforelse
                </ul>
            </x-ui.card>
            <x-ui.card title="Companies">
                <ul class="divide-y divide-gray-100 text-sm">
                    @forelse ($user->organisations as $organisation)
                        <li class="flex items-center justify-between py-2"><span class="text-gray-900">{{ $organisation->name }}</span><span class="text-xs uppercase text-gray-500">{{ $organisation->pivot->role }}</span></li>
                    @empty
                        <li class="py-2 text-gray-500">No company.</li>
                    @endforelse
                </ul>
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
