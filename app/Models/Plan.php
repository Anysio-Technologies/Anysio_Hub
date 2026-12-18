<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Plan extends Model
{
    use HasUlids;

    public const MODE_MONTHLY = 'monthly';
    public const MODE_YEARLY = 'yearly';

    public const LIMIT_DEMO = 'demo';

    protected $fillable = ['product_id', 'ref_code', 'name', 'price_mode', 'price', 'commission_rate', 'limits', 'status'];

    protected function casts(): array
    {
        return ['limits' => 'array', 'price' => 'integer', 'commission_rate' => 'integer'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function isFree(): bool
    {
        return $this->price <= 0;
    }

    /** Commission plans are billed per deal, not per period, so they have no end date. */
    public function isCommissionBased(): bool
    {
        return $this->commission_rate > 0;
    }

    /**
     * A demo plan is free for one period (a month on a monthly plan) and only for an account's first
     * subscription: once it ends the customer must choose another plan. Marked in limits, so no column is needed.
     */
    public function isDemo(): bool
    {
        return (bool) ($this->limits[self::LIMIT_DEMO] ?? false);
    }

    public function limit(string $key, int $default = 0): int
    {
        return (int) ($this->limits[$key] ?? $default);
    }
}
