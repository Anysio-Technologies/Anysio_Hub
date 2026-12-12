<x-app-layout>
    <x-ui.page-header title="Company" subtitle="Your company details. Anysio products show them on your invoices and documents." />

    <x-ui.card class="max-w-3xl">
        <x-form.form method="POST" :action="route('organisation.update')" enctype="multipart/form-data" :autofocus="false" class="space-y-4">
            <div>
                <x-form.input-label for="name" value="Company name" :required="true" />
                <x-form.text-input id="name" name="name" class="mt-1" :value="old('name', $organisation->name)" required />
                <x-form.input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-form.input-label for="ssm_new_number" value="SSM number (new)" />
                    <x-form.text-input id="ssm_new_number" name="ssm_new_number" class="mt-1" :value="old('ssm_new_number', $organisation->ssm_new_number)" />
                    <x-form.input-error :messages="$errors->get('ssm_new_number')" class="mt-2" />
                </div>
                <div>
                    <x-form.input-label for="ssm_old_number" value="SSM number (old)" />
                    <x-form.text-input id="ssm_old_number" name="ssm_old_number" class="mt-1" :value="old('ssm_old_number', $organisation->ssm_old_number)" />
                    <x-form.input-error :messages="$errors->get('ssm_old_number')" class="mt-2" />
                </div>
                <div>
                    <x-form.input-label for="phone" value="Phone" />
                    <x-form.text-input id="phone" name="phone" class="mt-1" :value="old('phone', $organisation->phone)" inputmode="tel" />
                    <x-form.input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>
                <div>
                    <x-form.input-label for="email" value="Company email" />
                    <x-form.text-input id="email" name="email" type="email" class="mt-1" :value="old('email', $organisation->email)" />
                    <x-form.input-error :messages="$errors->get('email')" class="mt-2" />
                </div>
            </div>
            <div>
                <x-form.input-label for="address" value="Address" />
                <x-form.textarea id="address" name="address" rows="3" class="mt-1">{{ old('address', $organisation->address) }}</x-form.textarea>
                <x-form.input-error :messages="$errors->get('address')" class="mt-2" />
            </div>
            <div>
                <x-form.input-label for="logo" value="Logo" info="JPG, PNG or WEBP, up to 2 MB." />
                @if ($organisation->logo_path)
                    <img src="{{ asset('storage/'.$organisation->logo_path) }}" alt="Current logo" class="mt-2 h-16 w-auto rounded border border-gray-200 bg-white p-1">
                @endif
                <x-form.file-input id="logo" name="logo" accept="image/jpeg,image/png,image/webp" class="mt-2" />
                <x-form.input-error :messages="$errors->get('logo')" class="mt-2" />
            </div>
            <div class="flex justify-end">
                <x-form.primary-button loading="loading">Save company</x-form.primary-button>
            </div>
        </x-form.form>
    </x-ui.card>
</x-app-layout>
