{{-- The invoice for products that have not sent their own layout (DocumentRenderer). Styles are inline because products show it on their own pages. --}}
@php
    use App\Support\Money;
    $money = fn (int $amount) => Money::format($amount, $invoice->currency);
    $label = 'font-size: 11px; font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; color: #64748b; margin: 0 0 4px;';
    $line = 'margin: 0; font-size: 13px; color: #475569;';
    $cell = 'padding: 10px 0; border-bottom: 1px solid #e2e8f0; font-size: 13px;';
@endphp
<div style="color: #0f172a; line-height: 1.5;">
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="vertical-align: top;">
                <p style="margin: 0; font-size: 18px; font-weight: 700;">{{ $issuer['name'] }}</p>
                @if (filled($issuer['registration_no'] ?? null))<p style="{{ $line }}">{{ $issuer['registration_no'] }}</p>@endif
                @if (filled($issuer['address'] ?? null))<p style="{{ $line }} white-space: pre-line;">{{ $issuer['address'] }}</p>@endif
                <p style="{{ $line }}">{{ collect([$issuer['phone'] ?? null, $issuer['email'] ?? null])->filter()->join(' · ') }}</p>
            </td>
            <td style="vertical-align: top; text-align: right;">
                <p style="margin: 0; font-size: 22px; font-weight: 700; color: #4f46e5;">INVOICE</p>
                <p style="{{ $line }}">{{ $invoice->invoice_no }}</p>
                <p style="{{ $line }}">Status: {{ strtoupper($invoice->status) }}</p>
            </td>
        </tr>
    </table>

    <table style="width: 100%; border-collapse: collapse; margin-top: 28px;">
        <tr>
            <td style="vertical-align: top;">
                <p style="{{ $label }}">Bill to</p>
                <p style="margin: 0; font-size: 14px; font-weight: 600;">{{ $organisation?->name ?? $invoice->user->name }}</p>
                @if ($organisation?->address)<p style="{{ $line }} white-space: pre-line;">{{ $organisation->address }}</p>@endif
                <p style="{{ $line }}">{{ $invoice->user->email }}</p>
            </td>
            <td style="vertical-align: top; text-align: right;">
                <p style="{{ $line }}">Invoice date: {{ $invoice->created_at?->format('d/m/Y') }}</p>
                @if ($invoice->due_date)<p style="{{ $line }}">Due date: {{ $invoice->due_date->format('d/m/Y') }}</p>@endif
            </td>
        </tr>
    </table>

    <table style="width: 100%; border-collapse: collapse; margin-top: 28px;">
        <tr>
            <th style="{{ $cell }} text-align: left; color: #64748b;">Description</th>
            <th style="{{ $cell }} text-align: right; color: #64748b;">Amount</th>
        </tr>
        <tr>
            <td style="{{ $cell }}">{{ $invoice->description ?: 'Subscription' }}</td>
            <td style="{{ $cell }} text-align: right;">{{ $money($invoice->total_amount) }}</td>
        </tr>
        <tr>
            <td style="padding: 10px 0 0; text-align: right; font-size: 13px; color: #475569;">Total</td>
            <td style="padding: 10px 0 0; text-align: right; font-size: 13px;">{{ $money($invoice->total_amount) }}</td>
        </tr>
        <tr>
            <td style="padding: 4px 0 0; text-align: right; font-size: 13px; color: #475569;">Paid</td>
            <td style="padding: 4px 0 0; text-align: right; font-size: 13px;">{{ $money($invoice->amount_paid) }}</td>
        </tr>
        <tr>
            <td style="padding: 8px 0 0; text-align: right; font-weight: 700;">Amount due</td>
            <td style="padding: 8px 0 0; text-align: right; font-size: 16px; font-weight: 700;">{{ $money($invoice->isOpen() ? $invoice->amount_balance : 0) }}</td>
        </tr>
    </table>

    @if ($invoice->isOpen() && $payTo->bank_account_no)
        <div style="margin-top: 28px; padding: 14px 16px; border: 1px solid #e2e8f0; border-radius: 12px;">
            <p style="{{ $label }}">Pay to</p>
            <p style="{{ $line }}">{{ $payTo->bank_name }} · {{ $payTo->bank_account_no }}</p>
            <p style="{{ $line }}">{{ $payTo->bank_account_name }}</p>
            <p style="{{ $line }}">Reference: {{ $invoice->invoice_no }}</p>
        </div>
    @endif
</div>
