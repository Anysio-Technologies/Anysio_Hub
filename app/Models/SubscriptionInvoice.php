<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionInvoice extends Model
{
    use HasUlids;

    public const STATUS_UNPAID = 'unpaid';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_PAID = 'paid';
    public const STATUS_VOID = 'void';

    public const OPEN_STATUSES = [self::STATUS_UNPAID, self::STATUS_PARTIAL];

    protected $fillable = [
        'subscription_id', 'user_id', 'currency', 'invoice_no', 'description', 'period', 'due_date',
        'total_amount', 'amount_paid', 'amount_balance', 'status', 'paid_at', 'document_template_id', 'remarks',
    ];

    protected static function booted(): void
    {
        // An invoice keeps the layout it was issued with, even after the product changes it.
        static::creating(function (self $invoice) {
            $invoice->document_template_id ??= DocumentTemplate::activeFor(
                Subscription::whereKey($invoice->subscription_id)->value('product_id'), 'invoice')?->id;
        });
    }

    protected function casts(): array
    {
        return [
            'period' => 'date',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'total_amount' => 'integer',
            'amount_paid' => 'integer',
            'amount_balance' => 'integer',
        ];
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', self::OPEN_STATUSES);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documentTemplate(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplate::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    /**
     * Receipt numbers of the approved payments: the invoice number, then R1, R2... in the
     * order the payments were made. Uses the loaded payments when they are loaded.
     *
     * @return array<string, string> receipt number by payment id
     */
    public function receiptNumbers(): array
    {
        $numbers = [];
        $this->payments->where('status', SubscriptionPayment::STATUS_APPROVED)
            ->sortBy(fn (SubscriptionPayment $payment) => $payment->created_at?->format('YmdHisu').$payment->id)
            ->values()->each(function (SubscriptionPayment $payment, int $index) use (&$numbers) {
                $numbers[$payment->id] = $this->invoice_no.'-R'.($index + 1);
            });

        return $numbers;
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }
}
