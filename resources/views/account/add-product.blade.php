{{-- An existing Anysio account adds a product with a package code (AddProductController). --}}
<x-guest-layout>
    <p class="text-xs font-semibold uppercase tracking-widest text-indigo-600">{{ $product->name }}</p>
    <h1 class="mb-1 mt-1 text-2xl font-bold text-slate-900">Add {{ $product->name }} to your account</h1>
    <p class="mb-6 text-sm text-gray-500">Signed in as <span class="font-semibold text-slate-800">{{ auth()->user()->email }}</span>. You keep one Anysio account for every Anysio product.</p>

    @if ($preview)
        <div class="mb-6 rounded-lg border border-indigo-200 bg-indigo-50 p-4 text-sm text-slate-800" data-preview>
            <p class="font-semibold">{{ $preview['plan']->name }}</p>
            <p class="mt-1">@if ($preview['trial_days'] > 0){{ \App\Services\ProductPricing::trialLabel($preview['trial_days']) }}, then @endif{{ $preview['price'] }} a {{ $preview['interval'] }}.</p>
        </div>
    @endif

    <x-form.form method="POST" action="{{ route('products.add.store', $product->key) }}" :focus-errors="true" class="space-y-4">
        <div>
            <x-form.input-label for="plan_code" value="Package code" :required="true" info="The package you chose, or the code Anysio gave you." />
            <x-form.text-input id="plan_code" class="mt-1" type="text" name="plan_code" :value="old('plan_code', $planCode)" required autocomplete="off" />
            <x-form.input-error :messages="$errors->get('plan_code')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between gap-3 pt-2">
            <a class="underline text-sm text-gray-600 hover:text-gray-900" href="{{ route('products.show', $product->key) }}">Back</a>
            <x-form.primary-button loading="loading">Add {{ $product->name }}</x-form.primary-button>
        </div>
    </x-form.form>
</x-guest-layout>
