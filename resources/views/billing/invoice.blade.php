@php use App\Support\Money; @endphp
<x-app-layout>
    <x-ui.page-header :title="'Invoice '.$invoice->invoice_no" :subtitle="$invoice->description">
        <x-slot name="actions">
            <a href="{{ route('billing.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-900">Back to billing</a>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            <div class="flex flex-wrap justify-between gap-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">From</p>
                    <p class="mt-1 text-sm font-semibold text-gray-900">{{ $bank['company'] }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Bill to</p>
                    <p class="mt-1 text-sm font-semibold text-gray-900">{{ $organisation?->name ?? $invoice->user->name }}</p>
                    @if ($organisation?->address)<p class="text-sm text-gray-600 whitespace-pre-line">{{ $organisation->address }}</p>@endif
                    <p class="text-sm text-gray-600">{{ $invoice->user->email }}</p>
                </div>
                <div class="text-right">
                    <x-ui.badge :status="$invoice->status" />
                    <p class="mt-2 text-sm text-gray-600">Issued {{ $invoice->created_at->format('d/m/Y') }}</p>
                    <p class="text-sm text-gray-600">Due {{ $invoice->due_date?->format('d/m/Y') ?? '-' }}</p>
                </div>
            </div>

            <dl class="mt-6 divide-y divide-gray-100 border-t border-gray-100 text-sm">
                <div class="flex justify-between py-3"><dt class="text-gray-700">{{ $invoice->description }}</dt><dd class="font-medium text-gray-900">{{ Money::format($invoice->total_amount) }}</dd></div>
                <div class="flex justify-between py-3"><dt class="text-gray-500">Paid</dt><dd class="text-gray-900">{{ Money::format($invoice->amount_paid) }}</dd></div>
                <div class="flex justify-between py-3"><dt class="font-semibold text-slate-900">Balance</dt><dd class="text-lg font-bold text-slate-900">{{ Money::format($invoice->amount_balance) }}</dd></div>
            </dl>

            @if ($invoice->payments->isNotEmpty())
                <h3 class="mt-6 mb-2 text-sm font-bold uppercase tracking-wider text-slate-900">Payments</h3>
                <ul class="divide-y divide-gray-100 text-sm">
                    @foreach ($invoice->payments as $payment)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span class="text-gray-700">{{ $payment->created_at->format('d/m/Y') }} · {{ Money::format($payment->amount) }} · Ref {{ $payment->reference ?? '-' }}</span>
                            <span class="flex items-center gap-2">
                                <x-ui.badge :status="$payment->status" />
                                @if ($payment->status === 'rejected' && $payment->remarks)<span class="text-xs text-rose-600">{{ $payment->remarks }}</span>@endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        @if ($invoice->isOpen())
            <x-ui.card title="Pay by bank transfer" subtitle="Transfer the balance, then upload your receipt here.">
                @if ($bank['bank_account_no'])
                    <dl class="mb-4 space-y-1 rounded-lg border border-indigo-100 bg-indigo-50 p-3 text-sm text-indigo-700">
                        <div><dt class="inline font-semibold">Bank:</dt> <dd class="inline">{{ $bank['bank_name'] }}</dd></div>
                        <div><dt class="inline font-semibold">Name:</dt> <dd class="inline">{{ $bank['bank_account_name'] }}</dd></div>
                        <div><dt class="inline font-semibold">Account no.:</dt> <dd class="inline">{{ $bank['bank_account_no'] }}</dd></div>
                    </dl>
                @endif

                @if ($invoice->payments->where('status', 'pending')->isNotEmpty())
                    <p class="text-sm text-amber-700">Your payment is waiting for review. We will update this invoice once it is confirmed.</p>
                @else
                    <x-form.form method="POST" :action="route('billing.invoices.pay', $invoice)" enctype="multipart/form-data" :autofocus="false" class="space-y-4"
                        x-data="receiptReader('{{ $readsReceipts ? route('billing.invoices.read-receipt', $invoice) : '' }}')">
                        @if ($readsReceipts)
                            {{-- Smart Receipt: the receipt is read as soon as it is picked. --}}
                            <div>
                                <div class="flex items-center justify-between">
                                    <x-form.input-label for="proof" value="Receipt" :required="true" />
                                    <span class="inline-flex items-center gap-1 rounded-full bg-indigo-600 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-white shadow-sm">
                                        <x-ui.sparkles class="h-3 w-3" /> Smart Receipt
                                    </span>
                                </div>
                                <label for="proof" class="mt-2 block cursor-pointer rounded-2xl border-2 border-dashed p-5 text-center transition"
                                    :class="dragging ? 'border-indigo-500 bg-indigo-50' : 'border-indigo-200 bg-gradient-to-br from-indigo-50 via-white to-white hover:border-indigo-400'"
                                    @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="drop($event)">
                                    <input type="file" id="proof" name="proof" accept="image/jpeg,image/png,application/pdf" class="sr-only" required x-ref="proof" @change="read($event.target.files[0])">
                                    <template x-if="state !== 'reading'">
                                        <div>
                                            <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-indigo-600 text-white shadow-md shadow-indigo-200">
                                                <x-ui.sparkles class="h-5 w-5" />
                                            </span>
                                            <p class="mt-3 text-sm font-semibold text-slate-900" x-text="fileName || 'Upload your bank receipt'"></p>
                                            <p class="mt-1 text-xs text-gray-500" x-show="!fileName">Drop it here or click to choose. We read the amount, date and reference for you.</p>
                                            <p class="mt-1 text-xs font-semibold text-indigo-600" x-show="fileName" x-cloak>Choose another file</p>
                                            <p class="mt-2 text-[11px] text-gray-400">JPG, PNG or PDF, up to 5 MB</p>
                                        </div>
                                    </template>
                                    <div x-show="state === 'reading'" x-cloak class="py-2" role="status">
                                        <span class="relative mx-auto flex h-11 w-11 items-center justify-center">
                                            <span class="absolute inset-0 animate-ping rounded-full bg-indigo-400 opacity-40"></span>
                                            <span class="relative flex h-11 w-11 items-center justify-center rounded-full bg-indigo-600 text-white"><x-ui.sparkles class="h-5 w-5" /></span>
                                        </span>
                                        <p class="mt-3 text-sm font-semibold text-indigo-700">Reading your receipt…</p>
                                        <p class="mt-1 text-xs text-gray-500">Finding the amount, date, status and reference</p>
                                    </div>
                                </label>
                                <x-form.input-error :messages="$errors->get('proof')" class="mt-2" />
                            </div>

                            <p x-show="state === 'failed'" x-cloak class="rounded-xl border border-gray-200 bg-gray-50 p-3 text-sm text-gray-600">We could not read this receipt. Please type the reference yourself.</p>

                            <div x-show="state === 'read'" x-cloak class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-indigo-200">
                                <div class="flex items-center justify-between bg-indigo-600 px-4 py-2 text-white">
                                    <span class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider"><x-ui.sparkles class="h-3.5 w-3.5" /> Read from your receipt</span>
                                    <span class="text-[11px] text-indigo-100">Please check it</span>
                                </div>
                                <dl class="grid grid-cols-3 divide-x divide-gray-100 text-center">
                                    <div class="px-2 py-3">
                                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">Amount</dt>
                                        <dd class="mt-1 text-sm font-bold text-slate-900" x-text="result.amount || '-'"></dd>
                                        <dd class="mt-1 text-[11px] font-semibold" :class="result.amount_matches ? 'text-emerald-600' : 'text-amber-600'" x-text="result.amount_matches ? '✓ Matches invoice' : '! Check amount'"></dd>
                                    </div>
                                    <div class="px-2 py-3">
                                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">Date</dt>
                                        <dd class="mt-1 text-sm font-bold text-slate-900" x-text="result.date || '-'"></dd>
                                    </div>
                                    <div class="px-2 py-3">
                                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">Status</dt>
                                        <dd class="mt-1 text-sm font-bold text-slate-900" x-text="result.status || '-'"></dd>
                                        <dd class="mt-1 text-[11px] font-semibold" :class="result.successful ? 'text-emerald-600' : 'text-amber-600'" x-text="result.successful ? '✓ Successful' : '! Not successful'"></dd>
                                    </div>
                                </dl>
                            </div>
                            <p x-show="state === 'read' && result.is_receipt === false" x-cloak role="alert" class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">This does not look like a payment receipt. Please check the file.</p>
                            <p x-show="state === 'read' && result.amount_note" x-cloak role="alert" class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800" x-text="result.amount_note + ' Please check the receipt, or pay the rest first.'"></p>
                            <p x-show="state === 'read' && result.successful === false" x-cloak role="alert" class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">The receipt does not say the transfer was successful. Please wait until it is.</p>
                        @else
                            <div>
                                <x-form.input-label for="proof" value="Receipt" :required="true" info="JPG, PNG or PDF, up to 5 MB." />
                                <x-form.file-input id="proof" name="proof" accept="image/jpeg,image/png,application/pdf" class="mt-1" required />
                                <x-form.input-error :messages="$errors->get('proof')" class="mt-2" />
                            </div>
                        @endif

                        <div>
                            <div class="flex items-center justify-between">
                                <x-form.input-label for="reference" value="Transfer reference" :required="true" />
                                <span x-show="filled" x-cloak class="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-600"><x-ui.sparkles class="h-3 w-3" /> Filled in from receipt</span>
                            </div>
                            <x-form.text-input id="reference" name="reference" class="mt-1" :value="old('reference')" required x-ref="reference"
                                x-bind:class="filled && '!border-indigo-300 !bg-indigo-50/60'" @input="filled = false" />
                            <x-form.input-error :messages="$errors->get('reference')" class="mt-2" />
                        </div>
                        <div>
                            <x-form.input-label for="remarks" value="Note" />
                            <x-form.textarea id="remarks" name="remarks" rows="2" class="mt-1">{{ old('remarks') }}</x-form.textarea>
                        </div>
                        <div class="flex justify-end">
                            <x-form.primary-button loading="loading">Submit payment</x-form.primary-button>
                        </div>
                    </x-form.form>
                @endif
            </x-ui.card>
        @endif
    </div>

    <script>
        // Reads the receipt as soon as it is picked and fills in the reference. Without a reading URL it does nothing.
        function receiptReader(url) {
            return {
                state: 'idle',
                result: {},
                fileName: '',
                filled: false,
                dragging: false,
                drop(event) {
                    this.dragging = false;
                    const file = event.dataTransfer.files[0];
                    if (!file) return;
                    const files = new DataTransfer();
                    files.items.add(file);
                    this.$refs.proof.files = files.files;
                    this.read(file);
                },
                async read(file) {
                    if (!url || !file) return;
                    this.fileName = file.name;
                    if (this.filled) { this.$refs.reference.value = ''; this.filled = false; }
                    this.state = 'reading';
                    const body = new FormData();
                    body.append('proof', file);
                    try {
                        const response = await fetch(url, {
                            method: 'POST',
                            body,
                            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                        });
                        const result = response.ok ? await response.json() : { read: false };
                        if (!result.read) { this.state = 'failed'; return; }
                        this.result = result;
                        this.state = 'read';
                        if (result.reference && !result.reference.includes('[?]') && !this.$refs.reference.value) {
                            this.$refs.reference.value = result.reference;
                            this.filled = true;
                        }
                    } catch (e) {
                        this.state = 'failed';
                    }
                },
            };
        }
    </script>
</x-app-layout>
