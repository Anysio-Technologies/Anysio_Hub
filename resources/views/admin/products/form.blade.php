@php use App\Support\Money; @endphp
<x-app-layout>
    <x-ui.page-header :title="$product->exists ? $product->name : 'Add product'">
        <x-slot name="actions">
            <a href="{{ route('admin.products.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-900">Back to products</a>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Product">
            <x-form.form :method="$product->exists ? 'PUT' : 'POST'" :action="$product->exists ? route('admin.products.update', $product) : route('admin.products.store')" :autofocus="false" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-form.input-label for="name" value="Name" :required="true" />
                        <x-form.text-input id="name" name="name" class="mt-1" :value="old('name', $product->name)" required />
                        <x-form.input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>
                    <div>
                        <x-form.input-label for="key" value="Key" :required="true" info="Short id used by the product, e.g. pms. Do not change it after the product is connected." />
                        <x-form.text-input id="key" name="key" class="mt-1" :value="old('key', $product->key)" required />
                        <x-form.input-error :messages="$errors->get('key')" class="mt-2" />
                    </div>
                </div>
                <div>
                    <x-form.input-label for="tagline" value="Tagline" />
                    <x-form.text-input id="tagline" name="tagline" class="mt-1" :value="old('tagline', $product->tagline)" />
                </div>
                <div>
                    <x-form.input-label for="description" value="Description" />
                    <x-form.textarea id="description" name="description" rows="3" class="mt-1">{{ old('description', $product->description) }}</x-form.textarea>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <x-form.input-label for="url" value="Product URL" />
                        <x-form.text-input id="url" name="url" type="url" class="mt-1" :value="old('url', $product->url)" placeholder="https://pms.anysio.com" />
                        <x-form.input-error :messages="$errors->get('url')" class="mt-2" />
                    </div>
                    <div>
                        <x-form.input-label for="sort_order" value="Order" />
                        <x-form.text-input id="sort_order" name="sort_order" type="number" min="0" class="mt-1" :value="old('sort_order', $product->sort_order ?? 0)" />
                    </div>
                </div>
                <div>
                    <x-form.input-label for="status" value="Status" />
                    <select id="status" name="status" class="mt-1 h-[38px] w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach (['live' => 'Live', 'coming_soon' => 'Coming soon', 'hidden' => 'Hidden'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $product->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="rounded-lg border border-gray-200 p-4 space-y-4">
                    <p class="text-sm text-gray-600">Connection. Usually filled in by <code class="text-xs">php artisan hub:product-client {{ $product->key ?: 'pms' }}</code>.</p>
                    <div>
                        <x-form.input-label for="webhook_url" value="Webhook URL" />
                        <x-form.text-input id="webhook_url" name="webhook_url" type="url" class="mt-1" :value="old('webhook_url', $product->webhook_url)" />
                        <x-form.input-error :messages="$errors->get('webhook_url')" class="mt-2" />
                    </div>
                    <div>
                        <x-form.input-label for="webhook_secret" value="New webhook secret" info="Leave empty to keep the saved secret. At least 32 characters." />
                        <x-form.password-input id="webhook_secret" name="webhook_secret" class="mt-1" autocomplete="off" />
                        <x-form.input-error :messages="$errors->get('webhook_secret')" class="mt-2" />
                    </div>
                    <p class="text-xs text-gray-500">OAuth client: {{ $product->oauth_client_id ?? 'not connected' }}</p>
                </div>
                <div class="flex justify-end">
                    <x-form.primary-button loading="loading">Save product</x-form.primary-button>
                </div>
            </x-form.form>
        </x-ui.card>

        @if ($product->exists)
            <x-ui.card title="Plans">
                <div class="mb-4 flex justify-end gap-2">
                    <a href="{{ route('admin.plan-codes.index', $product) }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">Package codes</a>
                    <a href="{{ route('admin.plans.create', $product) }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700">Add plan</a>
                </div>
                <ul class="divide-y divide-gray-100 text-sm">
                    @forelse ($product->plans as $plan)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div>
                                <a href="{{ route('admin.plans.edit', $plan) }}" class="font-medium text-indigo-600 hover:text-indigo-900">{{ $plan->name }}</a>
                                <p class="text-xs text-gray-500">Code {{ $plan->ref_code }}@unless ($plan->is_public) (issued codes only)@endunless · {{ Money::format($plan->price) }} {{ $plan->price_mode }}@if ($plan->prices_count) · {{ $plan->prices_count }} country prices @endif @if ($plan->trial_days) · {{ $plan->trial_days }} days free @endif @if ($plan->commission_rate) · {{ $plan->commission_rate / 100 }}% commission @endif</p>
                            </div>
                            <x-ui.badge :status="$plan->status" />
                        </li>
                    @empty
                        <li class="py-3 text-gray-500">No plans yet.</li>
                    @endforelse
                </ul>
            </x-ui.card>
        @endif
    </div>
</x-app-layout>
