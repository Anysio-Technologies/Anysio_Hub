<?php

namespace App\Jobs;

use App\Models\SubscriptionPayment;
use App\Services\ReceiptReader;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

/**
 * Reads a payment's receipt after it was submitted, for receipts the customer's page did not read first.
 */
class ReadPaymentReceipt implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public string $paymentId) {}

    public function handle(ReceiptReader $reader): void
    {
        $payment = SubscriptionPayment::find($this->paymentId);
        if (! $payment || $payment->receipt_read_at || ! $payment->proof_path || ! Storage::disk('local')->exists($payment->proof_path)) {
            return;
        }
        $reading = $reader->read(Storage::disk('local')->get($payment->proof_path), pathinfo($payment->proof_path, PATHINFO_EXTENSION));
        if ($reading !== null) {
            $payment->saveReceiptReading($reading);
        }
    }
}
