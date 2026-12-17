@php use App\Support\Money; @endphp
<x-app-layout>
    <x-ui.page-header title="Add user" subtitle="Open an Anysio account for someone. They can sign in to every product their plan includes.">
        <x-slot name="actions">
            <a href="{{ route('admin.users.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-900">Back to users</a>
        </x-slot>
    </x-ui.page-header>

    <x-ui.card class="max-w-3xl">
        <x-form.form method="POST" :action="route('admin.users.store')" :autofocus="false" class="space-y-4"
            x-data="{ randomEmail: {{ old('random_email') ? 'true' : 'false' }}, admin: {{ old('is_platform_admin') ? 'true' : 'false' }}, plan: @js(old('plan_id', '')), plans: @js($plans->mapWithKeys(fn ($p) => [$p->id => $p->product->key])), roles: @js($roles) }">
            <div>
                <x-form.input-label for="name" value="Name" :required="true" />
                <x-form.text-input id="name" name="name" class="mt-1" :value="old('name')" required />
                <x-form.input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
            <div>
                <x-form.input-label for="email" value="Email" :required="true" />
                <x-form.text-input id="email" name="email" type="email" class="mt-1" :value="old('email')" x-bind:disabled="randomEmail" x-bind:required="!randomEmail" />
                <x-form.input-error :messages="$errors->get('email')" class="mt-2" />
                <label class="mt-2 flex items-center gap-2 text-sm text-gray-700">
                    <x-form.checkbox name="random_email" value="1" x-model="randomEmail" />
                    No email yet (make up a sign-in email; send them the details yourself)
                </label>
            </div>
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <x-form.checkbox name="email_verified" value="1" :checked="(bool) old('email_verified')" />
                Mark the email as verified
            </label>
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <x-form.checkbox name="is_platform_admin" value="1" x-model="admin" />
                Anysio platform admin (no plan needed)
            </label>

            <div x-show="!admin" class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-form.input-label for="plan_id" value="Plan" :required="true" info="The plan code a customer would type when signing up." />
                    <select id="plan_id" name="plan_id" x-model="plan" x-bind:disabled="admin" class="mt-1 h-[38px] w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Choose a plan</option>
                        @foreach ($plans->groupBy('product.name') as $productName => $productPlans)
                            <optgroup label="{{ $productName }}">
                                @foreach ($productPlans as $plan)
                                    <option value="{{ $plan->id }}">{{ $plan->name }} · {{ $plan->ref_code }} ({{ Money::format($plan->price) }} {{ $plan->price_mode }})</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <x-form.input-error :messages="$errors->get('plan_id')" class="mt-2" />
                </div>
                <div x-show="plan && Object.keys(roles[plans[plan]] ?? {}).length">
                    <x-form.input-label for="account_role" value="Account type" :required="true" />
                    <select id="account_role" name="account_role" x-bind:disabled="admin" class="mt-1 h-[38px] w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <template x-for="(label, value) in (roles[plans[plan]] ?? {})" :key="value">
                            <option x-bind:value="value" x-text="label" x-bind:selected="value === @js(old('account_role'))"></option>
                        </template>
                    </select>
                    <x-form.input-error :messages="$errors->get('account_role')" class="mt-2" />
                </div>
                <p class="text-xs text-gray-500 sm:col-span-2">A paid plan starts as pending with its first invoice. Open the subscription to set it active, change dates or switch on add-ons such as Smart Scan.</p>
            </div>

            <div class="flex justify-end">
                <x-form.primary-button loading="loading">Create account</x-form.primary-button>
            </div>
        </x-form.form>
    </x-ui.card>
</x-app-layout>
