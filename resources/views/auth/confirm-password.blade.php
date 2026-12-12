<x-guest-layout>
    <h1 class="mb-1 text-2xl font-bold text-slate-900">Confirm your password</h1>
    <p class="mb-6 text-sm text-gray-600">This is a protected area. Type your password to continue.</p>

    <x-form.form method="POST" action="{{ route('password.confirm') }}">
        <div>
            <x-form.input-label for="password" value="Password" />
            <x-form.password-input id="password" class="mt-1" name="password" required autocomplete="current-password" />
            <x-form.input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div class="flex justify-end mt-6">
            <x-form.primary-button loading="loading">Confirm</x-form.primary-button>
        </div>
    </x-form.form>
</x-guest-layout>
