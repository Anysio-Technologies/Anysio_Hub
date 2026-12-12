<x-guest-layout>
    @php $invite = request()->boolean('invite'); @endphp
    <h1 class="mb-1 text-2xl font-bold text-slate-900">{{ $invite ? 'Set your password' : 'Choose a new password' }}</h1>
    <p class="mb-6 text-sm text-gray-600">{{ $invite ? 'Welcome to Anysio. Choose a password for your account.' : 'Type a new password for your Anysio account.' }}</p>

    <x-form.form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <x-form.input-label for="email" value="Email" />
            <x-form.text-input id="email" class="mt-1" type="email" name="email" :value="old('email', $request->email)" required autocomplete="username" />
            <x-form.input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-form.input-label for="password" value="Password" />
            <x-form.password-input id="password" class="mt-1" name="password" required autocomplete="new-password" />
            <p class="mt-2 text-xs italic text-gray-500">At least 8 characters, with letters and numbers.</p>
            <x-form.input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-form.input-label for="password_confirmation" value="Confirm password" />
            <x-form.password-input id="password_confirmation" class="mt-1" name="password_confirmation" required autocomplete="new-password" />
            <x-form.input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex justify-end pt-2">
            <x-form.primary-button loading="loading">Save password</x-form.primary-button>
        </div>
    </x-form.form>
</x-guest-layout>
