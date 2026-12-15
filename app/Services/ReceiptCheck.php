<?php

namespace App\Services;

use App\Models\SubscriptionPayment;
use App\Support\Money;
use Illuminate\Support\Carbon;

/**
 * Compares what was read from a payment's receipt with its invoice, for the admin who reviews it.
 * Each check is ['ok' => bool, 'text' => string]; a payment passes when every check is ok.
 */
class ReceiptCheck
{
    /** @return list<array{ok: bool, text: string}>|null null when the receipt was not read */
    public function for(SubscriptionPayment $payment): ?array
    {
        $reading = $payment->receipt_reading;
        if (! $reading) {
            return null;
        }
        if (($reading['printed']['is_payment_receipt'] ?? true) === false) {
            return [['ok' => false, 'text' => 'This does not look like a payment receipt']];
        }

        $checks = [];
        $amount = $reading['amount_sen'] ?? null;
        $checks[] = match (true) {
            $amount === null => ['ok' => false, 'text' => 'Amount could not be read'],
            $amount === $payment->amount => ['ok' => true, 'text' => 'Amount matches'],
            default => ['ok' => false, 'text' => 'Receipt shows '.Money::format($amount).', invoice is '.Money::format($payment->amount)],
        };
        $checks[] = match ($reading['successful'] ?? null) {
            true => ['ok' => true, 'text' => 'Transfer successful'],
            false => ['ok' => false, 'text' => 'Receipt says "'.($reading['printed']['status'] ?? '').'", not successful'],
            default => ['ok' => false, 'text' => 'Status could not be read'],
        };

        $date = isset($reading['date']) ? Carbon::parse($reading['date']) : null;
        $issued = $payment->invoice->created_at->copy()->subDay()->startOfDay();
        $checks[] = match (true) {
            $date === null => ['ok' => false, 'text' => 'Date could not be read'],
            $date->lt($issued) => ['ok' => false, 'text' => 'Paid on '.$date->format('d/m/Y').', before this invoice was issued'],
            $date->gt($payment->created_at->copy()->endOfDay()) => ['ok' => false, 'text' => 'Date '.$date->format('d/m/Y').' is after the receipt was uploaded'],
            default => ['ok' => true, 'text' => 'Paid on '.$date->format('d/m/Y')],
        };

        $reference = $reading['reference'] ?? null;
        // Only earlier payments: ULIDs sort by time, so the first upload of a receipt stays clean.
        $usedBefore = $reference === null ? null : SubscriptionPayment::where('id', '<', $payment->getKey())
            ->where('receipt_reference', $reference)
            ->where('status', '!=', SubscriptionPayment::STATUS_REJECTED)
            ->with('invoice')->first();
        $checks[] = match (true) {
            $reference === null => ['ok' => false, 'text' => 'Reference could not be read'],
            $usedBefore !== null => ['ok' => false, 'text' => 'Same reference as '.$usedBefore->invoice->invoice_no],
            default => ['ok' => true, 'text' => 'Reference not used before'],
        };

        if (($reading['printed']['confidence'] ?? 'high') === 'low') {
            $checks[] = ['ok' => false, 'text' => 'Some characters were hard to read: compare with the receipt'];
        }

        return $checks;
    }

    public function passes(?array $checks): bool
    {
        return $checks !== null && collect($checks)->every(fn ($check) => $check['ok']);
    }
}
