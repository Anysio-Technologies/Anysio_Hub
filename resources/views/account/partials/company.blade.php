@php
    $fromCompany = old('form') === 'company';
    $canReadSsm = app(\App\Services\SsmReader::class)->enabled();
@endphp
<x-ui.card id="company" title="Company" subtitle="Your company details. Anysio products show them on your invoices and documents.">
        <x-form.form method="POST" :action="route('organisation.update')" enctype="multipart/form-data" :autofocus="false" class="space-y-4">
            <input type="hidden" name="form" value="company">
            <div x-data="{
                    state: 'idle', message: '', unsure: [],
                    fields: { name: 'company_name', ssm_new_number: 'company_ssm_new_number', ssm_old_number: 'company_ssm_old_number', address: 'company_address' },
                    labels: { name: 'company name', ssm_new_number: 'SSM number (new)', ssm_old_number: 'SSM number (old)', address: 'address' },
                    async read(event) {
                        const file = event.target.files[0];
                        if (!file || !@js($canReadSsm)) return;
                        this.state = 'reading'; this.message = ''; this.unsure = [];
                        const body = new FormData();
                        body.append('ssm_cert', file);
                        try {
                            const response = await fetch(@js(route('organisation.ssm.read')), {
                                method: 'POST', body,
                                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                            });
                            const data = await response.json();
                            if (!response.ok) { this.state = 'failed'; this.message = data.message || 'The document could not be read. Type the details yourself.'; return; }
                            for (const [key, id] of Object.entries(this.fields)) {
                                if (data[key]) { const input = document.getElementById(id); input.value = data[key]; input.dispatchEvent(new Event('input')); }
                            }
                            this.unsure = data.unsure.map(key => this.labels[key]);
                            this.state = 'done';
                        } catch (e) {
                            this.state = 'failed'; this.message = 'The document could not be read. Type the details yourself.';
                        }
                    },
                }">
                <x-form.input-label for="company_ssm_cert" value="SSM certificate" info="PDF, JPG, PNG or WEBP, up to 10 MB. The certificate or e-Info company profile." />
                @if ($organisation->ssm_cert_path)
                    <a href="{{ route('organisation.ssm.cert') }}" target="_blank" class="mt-2 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-800">View current certificate</a>
                @endif
                <x-form.file-input id="company_ssm_cert" name="ssm_cert" accept="application/pdf,image/jpeg,image/png,image/webp" class="mt-2" x-on:change="read($event)" x-bind:disabled="state === 'reading'" />
                @if ($canReadSsm)
                    <p class="mt-2 text-xs italic text-gray-500" x-show="state === 'idle'">We read the company name, SSM numbers and address from it and fill them in below.</p>
                    <p class="mt-2 flex items-center gap-2 text-sm text-gray-600" x-show="state === 'reading'" x-cloak>
                        <svg class="h-4 w-4 animate-spin text-indigo-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                        Reading the certificate...
                    </p>
                    <p class="mt-2 text-sm text-emerald-700" x-show="state === 'done' && unsure.length === 0" x-cloak>Filled in from the certificate. Check the details, then save.</p>
                    <p class="mt-2 text-sm text-amber-700" x-show="state === 'done' && unsure.length > 0" x-cloak>
                        Filled in from the certificate. Check <span x-text="unsure.join(', ')"></span> carefully: it may be read wrong.
                    </p>
                    <p class="mt-2 text-sm text-red-600" x-show="state === 'failed'" x-text="message" x-cloak></p>
                @else
                    <p class="mt-2 text-sm text-amber-700">
                        Automatic reading is off, so the certificate is only saved. Please type the details below.
                        @if (Auth::user()->is_platform_admin)
                            To turn it on, set <code class="text-xs">ANTHROPIC_API_KEY</code> in the Hub's <code class="text-xs">.env</code> and run <code class="text-xs">php artisan optimize:clear</code>.
                        @endif
                    </p>
                @endif
                <x-form.input-error :messages="$errors->company->get('ssm_cert')" class="mt-2" />
            </div>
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
