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
                        <div>
                            <x-form.input-label for="proof" value="Receipt" :required="true" info="JPG, PNG or PDF, up to 5 MB." />
                            <x-form.file-input id="proof" name="proof" accept="image/jpeg,image/png,application/pdf" class="mt-1" required @change="read($event.target.files[0])" />
                            <x-form.input-error :messages="$errors->get('proof')" class="mt-2" />
                        </div>

                        <p x-show="state === 'reading'" x-cloak class="flex items-center gap-2 text-sm text-indigo-700">
                            <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2" class="opacity-25"/><path d="M21 12a9 9 0 00-9-9" stroke="currentColor" stroke-width="2"/></svg>
                            Reading your receipt…
                        </p>
                        <p x-show="state === 'failed'" x-cloak class="text-sm text-gray-500">We could not read this receipt. Please type the reference yourself.</p>
                        <div x-show="state === 'read'" x-cloak class="space-y-2 rounded-lg border border-indigo-100 bg-indigo-50 p-3 text-sm text-indigo-700">
                            <p class="font-semibold">Read from your receipt. Please check it.</p>
                            <dl class="grid grid-cols-[auto,1fr] gap-x-3 gap-y-1">
                                <dt>Amount</dt><dd class="font-medium text-gray-900" x-text="result.amount || '-'"></dd>
                                <dt>Date</dt><dd class="font-medium text-gray-900" x-text="result.date || '-'"></dd>
                                <dt>Status</dt><dd class="font-medium text-gray-900" x-text="result.status || '-'"></dd>
                            </dl>
                        </div>
                        <p x-show="state === 'read' && result.is_receipt === false" x-cloak role="alert" class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">This does not look like a payment receipt. Please check the file.</p>
                        <p x-show="state === 'read' && result.amount_note" x-cloak role="alert" class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800" x-text="result.amount_note + ' Please check the receipt, or pay the rest first.'"></p>
                        <p x-show="state === 'read' && result.successful === false" x-cloak role="alert" class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">The receipt does not say the transfer was successful. Please wait until it is.</p>

                        <div>
                            <x-form.input-label for="reference" value="Transfer reference" :required="true" />
                            <x-form.text-input id="reference" name="reference" class="mt-1" :value="old('reference')" required x-ref="reference" />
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
                async read(file) {
                    if (!url || !file) return;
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
                        }
                    } catch (e) {
                        this.state = 'failed';
                    }
                },
            };
        }
    </script>
</x-app-layout>
