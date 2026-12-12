<x-guest-layout>
    <h1 class="mb-1 text-2xl font-bold text-slate-900">Forgot your password?</h1>
    <p class="mb-6 text-sm text-gray-600">Type your email and we will send you a link to choose a new password. This also works if you were invited and have not set a password yet.</p>

    <x-form.form method="POST" action="{{ route('password.email') }}">
        <div>
            <x-form.input-label for="email" value="Email" />
            <x-form.text-input id="email" class="mt-1" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-form.input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between gap-3 mt-6">
            <a class="underline text-sm text-gray-600 hover:text-gray-900" href="{{ route('login') }}">Back to sign in</a>
            <x-form.primary-button loading="loading">Email me a link</x-form.primary-button>
        </div>
    </x-form.form>
</x-guest-layout>
