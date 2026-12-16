<x-app-layout>
    <x-ui.page-header title="Profile" subtitle="Your sign-in details for every Anysio product." />

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Your details" subtitle="Changes show in every Anysio product.">
            <x-form.form method="PATCH" :action="route('account.update')" :autofocus="false" class="space-y-4">
                <div>
                    <x-form.input-label for="name" value="Name" :required="true" />
                    <x-form.text-input id="name" name="name" class="mt-1" :value="old('form') === 'company' ? $user->name : old('name', $user->name)" required autocomplete="name" />
                    <x-form.input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <x-form.input-label for="email" value="Email" :required="true" />
                    <x-form.text-input id="email" name="email" type="email" class="mt-1" :value="old('form') === 'company' ? $user->email : old('email', $user->email)" required autocomplete="username" />
                    <p class="mt-2 text-xs italic text-gray-500">If you change it, we send a link to verify the new email.</p>
                    <x-form.input-error :messages="$errors->get('email')" class="mt-2" />
                </div>
                <div class="flex justify-end">
                    <x-form.primary-button loading="loading">Save</x-form.primary-button>
                </div>
            </x-form.form>
        </x-ui.card>

        <x-ui.card title="Password" subtitle="Use a long password that you do not use anywhere else.">
            <x-form.form method="PUT" :action="route('password.update')" :autofocus="false" class="space-y-4">
                @if ($user->hasPassword())
                    <div>
                        <x-form.input-label for="current_password" value="Current password" :required="true" />
                        <x-form.password-input id="current_password" name="current_password" class="mt-1" autocomplete="current-password" />
                        <x-form.input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
                    </div>
                @endif
                <div>
                    <x-form.input-label for="password" value="New password" :required="true" />
                    <x-form.password-input id="password" name="password" class="mt-1" autocomplete="new-password" />
                    <x-form.input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
                </div>
                <div>
                    <x-form.input-label for="password_confirmation" value="Confirm new password" :required="true" />
                    <x-form.password-input id="password_confirmation" name="password_confirmation" class="mt-1" autocomplete="new-password" />
                </div>
                <div class="flex justify-end">
                    <x-form.primary-button loading="loading">Change password</x-form.primary-button>
                </div>
            </x-form.form>
        </x-ui.card>

        <div class="lg:col-span-2">
            @include('account.partials.company')
        </div>

        <div class="lg:col-span-2">
            @include('account.partials.passkeys')
        </div>
    </div>
</x-app-layout>
