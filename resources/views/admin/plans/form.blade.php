@php
    use App\Http\Controllers\Admin\PlanController;
    $limitValue = fn (string $key) => old('limits.'.$key, isset($plan->limits[$key]) ? ($key === 'extra_lease_price' ? $plan->limits[$key] / 100 : $plan->limits[$key]) : null);
@endphp
<x-app-layout>
    <x-ui.page-header :title="($plan->exists ? 'Edit plan' : 'Add plan').' · '.$product->name">
        <x-slot name="actions">
            <a href="{{ route('admin.products.edit', $product) }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-900">Back to {{ $product->name }}</a>
        </x-slot>
    </x-ui.page-header>

    <x-ui.card class="max-w-3xl">
        <x-form.form :method="$plan->exists ? 'PUT' : 'POST'" :action="$plan->exists ? route('admin.plans.update', $plan) : route('admin.plans.store', $product)" :autofocus="false" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-form.input-label for="name" value="Plan name" :required="true" />
                    <x-form.text-input id="name" name="name" class="mt-1" :value="old('name', $plan->name)" required />
                    <x-form.input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <x-form.input-label for="ref_code" value="Plan code" :required="true" info="Customers type this code when they create an account." />
                    <x-form.text-input id="ref_code" name="ref_code" class="mt-1" :value="old('ref_code', $plan->ref_code)" required />
                    <x-form.input-error :messages="$errors->get('ref_code')" class="mt-2" />
                </div>
                <div>
                    <x-form.input-label for="price" value="Price (RM)" :required="true" />
                    <x-form.text-input id="price" name="price" type="number" step="0.01" min="0" class="mt-1" :value="old('price', $plan->exists ? $plan->price / 100 : 0)" required />
                    <x-form.input-error :messages="$errors->get('price')" class="mt-2" />
                </div>
                <div>
                    <x-form.input-label for="price_mode" value="Billed" />
                    <select id="price_mode" name="price_mode" class="mt-1 h-[38px] w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="monthly" @selected(old('price_mode', $plan->price_mode) === 'monthly')>Monthly</option>
                        <option value="yearly" @selected(old('price_mode', $plan->price_mode) === 'yearly')>Yearly</option>
                    </select>
                </div>
                <div>
                    <x-form.input-label for="commission_rate" value="Commission (%)" info="Commission plans have no end date." />
                    <x-form.text-input id="commission_rate" name="commission_rate" type="number" step="0.01" min="0" max="100" class="mt-1" :value="old('commission_rate', $plan->exists ? $plan->commission_rate / 100 : 0)" />
                    <x-form.input-error :messages="$errors->get('commission_rate')" class="mt-2" />
                </div>
                <div>
                    <x-form.input-label for="status" value="Status" />
                    <select id="status" name="status" class="mt-1 h-[38px] w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="active" @selected(old('status', $plan->status) === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $plan->status) === 'inactive')>Inactive (code no longer accepted)</option>
                    </select>
                </div>
                <div>
                    <x-form.input-label for="trial_days" value="Free days" info="Days free before the first invoice is due. Each person gets one free trial per product. 0 = billed at once." />
                    <x-form.text-input id="trial_days" name="trial_days" type="number" min="0" max="365" class="mt-1" :value="old('trial_days', $plan->trial_days ?? 0)" />
                    <x-form.input-error :messages="$errors->get('trial_days')" class="mt-2" />
                </div>
                <label class="flex items-center gap-2 self-end pb-2 text-sm text-gray-700">
                    <input type="hidden" name="is_public" value="0">
                    <x-form.checkbox name="is_public" value="1" :checked="old('is_public', $plan->is_public ?? true)" />
                    Anyone can use the plan code (untick: only issued codes)
                </label>
            </div>

            @php($priceRows = $plan->exists ? $plan->prices->keyBy('country') : collect())
            <details class="rounded-lg border border-gray-200 p-4" @if ($priceRows->isNotEmpty() || $errors->has('prices.*')) open @endif>
                <summary class="cursor-pointer text-sm font-semibold text-slate-800">Prices by country ({{ $priceRows->count() }})</summary>
                <p class="mt-2 text-xs text-gray-500">The customer's country (from their IP address at sign-up) picks the price and currency. "Any other country" is used when theirs has no row. With no rows at all, the Price (RM) above is used. Leave a row empty for no price of its own.</p>
                <div class="mt-3 grid gap-x-4 gap-y-2 sm:grid-cols-2">
                    @foreach (['*' => 'Any other country'] + collect(config('product_pricing.countries', []))->sort()->all() as $code => $name)
                        @php($row = $priceRows->get($code))
                        <div class="flex items-center gap-2">
                            <span class="w-40 truncate text-sm text-gray-700">{{ $name }}</span>
                            <x-form.text-input :name="'prices['.$code.'][currency]'" maxlength="3" placeholder="MYR" class="w-20 uppercase" :aria-label="$name.' currency'" :value="old('prices.'.$code.'.currency', $row?->currency)" />
                            <x-form.text-input :name="'prices['.$code.'][amount]'" type="number" step="0.01" min="0" class="w-32" :aria-label="$name.' price'" :value="old('prices.'.$code.'.amount', $row ? \App\Support\Money::toUnits($row->amount, $row->currency) : null)" />
                        </div>
                    @endforeach
                </div>
                <x-form.input-error :messages="collect($errors->get('prices.*'))->flatten()->unique()->all()" class="mt-2" />
            </details>
            <div>
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <x-form.checkbox name="is_demo" value="1" :checked="(bool) old('is_demo', $plan->isDemo())" />
                    Demo plan: free for one period, only as an account's first plan. When it ends the customer chooses a paid plan.
                </label>
                <x-form.input-error :messages="$errors->get('is_demo')" class="mt-2" />
            </div>

            @if ($product->key === 'pms')
                <fieldset class="rounded-lg border border-gray-200 p-4">
                    <legend class="px-1 text-sm font-semibold text-slate-800">PMS limits</legend>
                    <div class="grid gap-4 sm:grid-cols-3">
                        @foreach (PlanController::LIMIT_FIELDS as $key => $label)
                            <div>
                                <x-form.input-label :for="'limit-'.$key" :value="$label" />
                                <x-form.text-input :id="'limit-'.$key" :name="'limits['.$key.']'" type="number" min="0" :step="$key === 'extra_lease_price' ? '0.01' : '1'" class="mt-1" :value="$limitValue($key)" />
                                <x-form.input-error :messages="$errors->get('limits.'.$key)" class="mt-2" />
                            </div>
                        @endforeach
                    </div>
                </fieldset>
            @endif

            <div class="flex justify-end">
                <x-form.primary-button loading="loading">Save plan</x-form.primary-button>
            </div>
        </x-form.form>
    </x-ui.card>
</x-app-layout>
