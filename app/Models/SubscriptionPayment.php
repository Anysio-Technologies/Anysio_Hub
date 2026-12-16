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
        'status', 'reviewed_by', 'reviewed_at', 'remarks', 'document_template_id', 'payment_date',
    ];

    protected static function booted(): void
    {
        // A receipt keeps the layout in use on the day the payment was approved.
        static::saving(function (self $payment) {
            if ($payment->status === self::STATUS_APPROVED && ! $payment->document_template_id) {
                $productId = Subscription::whereKey(SubscriptionInvoice::whereKey($payment->subscription_invoice_id)->value('subscription_id'))->value('product_id');
                $payment->document_template_id = DocumentTemplate::activeFor($productId, 'receipt')?->id;
            }
        });
    }

    protected function casts(): array
    {
        return ['amount' => 'integer', 'reviewed_at' => 'datetime', 'payment_date' => 'date'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'subscription_invoice_id');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function documentTemplate(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplate::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
