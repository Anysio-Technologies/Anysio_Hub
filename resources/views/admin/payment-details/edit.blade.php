<x-app-layout>
    <x-ui.page-header title="Payment details" subtitle="Your bank account and DuitNow QR. Customers see them when they pay a subscription invoice in any Anysio product." />

    <x-ui.card class="max-w-3xl">
        <x-form.form method="PUT" :action="route('admin.payment-details.update')" enctype="multipart/form-data" :autofocus="false" class="space-y-4">
            <div>
                <x-form.input-label for="company" value="Company name" :required="true" info="Shown as the sender on receipts." />
                <x-form.text-input id="company" name="company" class="mt-1" :value="old('company', $details->company)" required autocomplete="organization" />
                <x-form.input-error :messages="$errors->get('company')" class="mt-2" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-form.input-label for="bank_name" value="Bank" :required="true" />
                    <x-form.text-input id="bank_name" name="bank_name" class="mt-1" :value="old('bank_name', $details->bank_name)" placeholder="Maybank" required />
                    <x-form.input-error :messages="$errors->get('bank_name')" class="mt-2" />
                </div>
                <div>
                    <x-form.input-label for="bank_account_no" value="Account number" :required="true" />
                    <x-form.text-input id="bank_account_no" name="bank_account_no" class="mt-1" :value="old('bank_account_no', $details->bank_account_no)" inputmode="numeric" autocomplete="off" required />
                    <x-form.input-error :messages="$errors->get('bank_account_no')" class="mt-2" />
                </div>
            </div>
            <div>
                <x-form.input-label for="bank_account_name" value="Account name" :required="true" info="The name the bank shows for this account." />
                <x-form.text-input id="bank_account_name" name="bank_account_name" class="mt-1" :value="old('bank_account_name', $details->bank_account_name)" autocomplete="off" required />
                <x-form.input-error :messages="$errors->get('bank_account_name')" class="mt-2" />
            </div>
            <div>
                <x-form.input-label for="qr" value="DuitNow QR" info="JPG, PNG or WEBP, up to 2 MB. It must be for the account above." />
                @if ($details->qrUrl())
                    <img src="{{ $details->qrUrl() }}" alt="Current DuitNow QR" class="mt-2 h-40 w-40 rounded-xl border border-gray-200 bg-white object-contain p-2">
                    <label class="mt-2 flex items-center gap-2 text-sm text-gray-600">
                        <x-form.checkbox name="remove_qr" value="1" />
                        Remove this QR
                    </label>
                @endif
                <x-form.file-input id="qr" name="qr" accept="image/jpeg,image/png,image/webp" class="mt-2" />
                <x-form.input-error :messages="$errors->get('qr')" class="mt-2" />
            </div>
            @if (Auth::user()->hasPassword())
                <div class="border-t border-gray-100 pt-4">
                    <x-form.input-label for="current_password" value="Your password" :required="true" info="We ask because this decides where customers' money goes." />
                    <x-form.password-input id="current_password" name="current_password" class="mt-1" autocomplete="current-password" required />
                    <x-form.input-error :messages="$errors->get('current_password')" class="mt-2" />
                </div>
            @endif
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-gray-500">
                    @if ($details->exists)
                        Last changed {{ $details->updated_at->format('d/m/Y H:i') }}@if ($details->editor) by {{ $details->editor->name }}@endif.
                    @endif
                </p>
                <x-form.primary-button loading="loading">Save payment details</x-form.primary-button>
            </div>
        </x-form.form>
    </x-ui.card>
</x-app-layout>
