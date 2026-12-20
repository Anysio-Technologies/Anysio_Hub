<x-guest-layout>
    <p class="text-xs font-semibold uppercase tracking-widest text-indigo-600">{{ $product->name }}</p>
    <h1 class="mb-1 mt-1 text-2xl font-bold text-slate-900">Create your {{ $product->name }} account</h1>
    <p class="mb-6 text-sm text-gray-500">This is an Anysio account. Later you can use the same account for every other Anysio product.</p>

    <x-form.form method="POST" action="{{ route('register') }}" :focus-errors="true" class="space-y-4">
        <input type="hidden" name="product" value="{{ $product->key }}">
        <div>
            <x-form.input-label for="name" value="Your name" :required="true" />
            <x-form.text-input id="name" class="mt-1" type="text" name="name" :value="old('name')" required autocomplete="name" />
            <x-form.input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-form.input-label for="email" value="Email" :required="true" />
            <x-form.text-input id="email" class="mt-1" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-form.input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-form.input-label for="company_name" value="Company name" info="Shown on your invoices and documents. You can change it later in Company." />
            <x-form.text-input id="company_name" class="mt-1" type="text" name="company_name" :value="old('company_name')" autocomplete="organization" />
            <x-form.input-error :messages="$errors->get('company_name')" class="mt-2" />
        </div>

        <div>
            <p class="block text-sm font-medium text-gray-700">Country</p>
            <p class="mt-1 text-sm text-slate-900" data-country>{{ $countryName ?? 'We could not tell from your location. Anysio will confirm it with you.' }}</p>
            <p class="mt-1 text-xs text-gray-500">Taken from where you are signing up from. It decides your prices and currency, so it can't be changed here. Wrong? Contact Anysio after signing up.</p>
        </div>

        <div>
            <x-form.input-label for="plan_code" value="Plan code" :required="true" info="The reference code Anysio gave you for your {{ $product->name }} plan." />
            <x-form.text-input id="plan_code" class="mt-1" type="text" name="plan_code" :value="old('plan_code', $planCode)" required autocomplete="off" />
            <x-form.input-error :messages="$errors->get('plan_code')" class="mt-2" />
        </div>

        @if ($roles)
            <fieldset>
                <legend class="block text-sm font-medium uppercase text-gray-700">Account type <span class="text-red-500">*</span></legend>
                <div class="mt-2 space-y-2">
                    @foreach ($roles as $value => $label)
                        <label class="flex items-start gap-2 text-sm text-gray-700">
                            <input type="radio" name="account_role" value="{{ $value }}" @checked(old('account_role') === $value)
                                class="mt-0.5 border-gray-300 text-indigo-600 focus:ring-indigo-500">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                <x-form.input-error :messages="$errors->get('account_role')" class="mt-2" />
            </fieldset>
        @endif

        <div>
            <x-form.input-label for="password" value="Password" :required="true" />
            <x-form.password-input id="password" class="mt-1" name="password" required autocomplete="new-password" />
            <p class="mt-2 text-xs italic text-gray-500">At least 8 characters, with letters and numbers.</p>
            <x-form.input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-form.input-label for="password_confirmation" value="Confirm password" :required="true" />
            <x-form.password-input id="password_confirmation" class="mt-1" name="password_confirmation" required autocomplete="new-password" />
        </div>

        <div>
            <label class="flex items-start gap-2 text-sm text-gray-700">
                <x-form.checkbox name="terms" value="1" :checked="old('terms')" class="mt-0.5" required />
                <span>
                    I agree to the
                    @forelse ($legalDocuments as $document)
                        <span class="font-semibold">{{ $document->title }}</span>@if (! $loop->last) and @endif
                    @empty
                        Anysio terms of service and privacy policy
                    @endforelse
                    .
                </span>
            </label>
            <x-form.input-error :messages="$errors->get('terms')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between gap-3 pt-2">
            <a class="underline text-sm text-gray-600 hover:text-gray-900" href="{{ route('login') }}">Already have an account?</a>
            <x-form.primary-button loading="loading">Create account</x-form.primary-button>
        </div>
    </x-form.form>
</x-guest-layout>
