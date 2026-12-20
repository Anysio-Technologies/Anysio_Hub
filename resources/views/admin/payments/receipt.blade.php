@php use App\Support\Money; $invoice = $payment->invoice; @endphp
<x-app-layout>
    <x-ui.page-header :title="'Receipt '.$receiptNo" :subtitle="'For invoice '.$invoice->invoice_no">
        <x-slot name="actions">
            <x-form.secondary-button type="button" class="print:hidden" onclick="window.print()">Print</x-form.secondary-button>
        </x-slot>
    </x-ui.page-header>

    <x-ui.card class="max-w-3xl">
        <div class="flex flex-wrap justify-between gap-6">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">From</p>
                <p class="mt-1 text-sm font-semibold text-gray-900">{{ $bank['company'] }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Received from</p>
                <p class="mt-1 text-sm font-semibold text-gray-900">{{ $organisation?->name ?? $invoice->user->name }}</p>
                @if ($organisation?->address)<p class="text-sm text-gray-600 whitespace-pre-line">{{ $organisation->address }}</p>@endif
                <p class="text-sm text-gray-600">{{ $invoice->user->email }}</p>
            </div>
            <div class="text-right">
                <x-ui.badge status="paid" />
                <p class="mt-2 text-sm text-gray-600">Receipt no. {{ $receiptNo }}</p>
                <p class="text-sm text-gray-600">Date {{ ($payment->reviewed_at ?? $payment->created_at)->format('d/m/Y') }}</p>
            </div>
        </div>

        <dl class="mt-6 divide-y divide-gray-100 border-t border-gray-100 text-sm">
            <div class="flex justify-between py-3"><dt class="text-gray-700">{{ $invoice->description }} (invoice {{ $invoice->invoice_no }})</dt><dd class="text-gray-900">{{ Money::format($invoice->total_amount, $invoice->currency) }}</dd></div>
            <div class="flex justify-between py-3"><dt class="text-gray-500">Payment method</dt><dd class="text-gray-900">{{ str($payment->method)->replace('_', ' ')->title() }}</dd></div>
            <div class="flex justify-between py-3"><dt class="text-gray-500">Reference</dt><dd class="text-gray-900">{{ $payment->reference ?? '-' }}</dd></div>
            <div class="flex justify-between py-3"><dt class="font-semibold text-slate-900">Amount received</dt><dd class="text-lg font-bold text-slate-900">{{ Money::format($payment->amount, $payment->currency) }}</dd></div>
            <div class="flex justify-between py-3"><dt class="text-gray-500">Balance after this payment</dt><dd class="text-gray-900">{{ Money::format($invoice->amount_balance, $invoice->currency) }}</dd></div>
        </dl>
    </x-ui.card>
</x-app-layout>
