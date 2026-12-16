@php $fromCompany = old('form') === 'company'; @endphp
<x-ui.card id="company" title="Company" subtitle="Your company details. Anysio products show them on your invoices and documents.">
        <x-form.form method="POST" :action="route('organisation.update')" enctype="multipart/form-data" :autofocus="false" class="space-y-4">
            <input type="hidden" name="form" value="company">
            <div>
                <x-form.input-label for="company_name" value="Company name" :required="true" />
                <x-form.text-input id="company_name" name="name" class="mt-1" :value="$fromCompany ? old('name') : $organisation->name" required />
                <x-form.input-error :messages="$errors->company->get('name')" class="mt-2" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-form.input-label for="company_ssm_new_number" value="SSM number (new)" />
                    <x-form.text-input id="company_ssm_new_number" name="ssm_new_number" class="mt-1" :value="$fromCompany ? old('ssm_new_number') : $organisation->ssm_new_number" />
                    <x-form.input-error :messages="$errors->company->get('ssm_new_number')" class="mt-2" />
                </div>
                <div>
                    <x-form.input-label for="company_ssm_old_number" value="SSM number (old)" />
                    <x-form.text-input id="company_ssm_old_number" name="ssm_old_number" class="mt-1" :value="$fromCompany ? old('ssm_old_number') : $organisation->ssm_old_number" />
                    <x-form.input-error :messages="$errors->company->get('ssm_old_number')" class="mt-2" />
                </div>
                <div>
                    <x-form.input-label for="company_phone" value="Phone" />
                    <x-form.text-input id="company_phone" name="phone" class="mt-1" :value="$fromCompany ? old('phone') : $organisation->phone" inputmode="tel" />
                    <x-form.input-error :messages="$errors->company->get('phone')" class="mt-2" />
                </div>
                <div>
                    <x-form.input-label for="company_email" value="Company email" />
                    <x-form.text-input id="company_email" name="email" type="email" class="mt-1" :value="$fromCompany ? old('email') : $organisation->email" />
                    <x-form.input-error :messages="$errors->company->get('email')" class="mt-2" />
                </div>
            </div>
            <div>
                <x-form.input-label for="company_address" value="Address" />
                <x-form.textarea id="company_address" name="address" rows="3" class="mt-1">{{ $fromCompany ? old('address') : $organisation->address }}</x-form.textarea>
                <x-form.input-error :messages="$errors->company->get('address')" class="mt-2" />
            </div>
            <div>
                <x-form.input-label for="company_logo" value="Logo" info="JPG, PNG or WEBP, up to 2 MB." />
                @if ($organisation->logo_path)
                    <img src="{{ asset('storage/'.$organisation->logo_path) }}" alt="Current logo" class="mt-2 h-16 w-auto rounded border border-gray-200 bg-white p-1">
                @endif
                <x-form.file-input id="company_logo" name="logo" accept="image/jpeg,image/png,image/webp" class="mt-2" />
                <x-form.input-error :messages="$errors->company->get('logo')" class="mt-2" />
            </div>
            <div class="flex justify-end">
                <x-form.primary-button loading="loading">Save company</x-form.primary-button>
            </div>
        </x-form.form>
</x-ui.card>
