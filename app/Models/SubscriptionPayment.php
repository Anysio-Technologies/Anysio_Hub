<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionPayment extends Model
{
    use HasUlids;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'subscription_invoice_id', 'user_id', 'amount', 'method', 'reference', 'proof_path',
        'status', 'reviewed_by', 'reviewed_at', 'remarks', 'receipt_reading', 'receipt_reference', 'receipt_read_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'reviewed_at' => 'datetime', 'receipt_reading' => 'array', 'receipt_read_at' => 'datetime'];
    }

    /** Keep what was read from the receipt, and its reference on its own column so reuse can be found. */
    public function saveReceiptReading(array $reading): void
    {
        $this->forceFill([
            'receipt_reading' => $reading,
            'receipt_reference' => $reading['reference'] ?? null,
            'receipt_read_at' => now(),
        ])->save();
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'subscription_invoice_id');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
