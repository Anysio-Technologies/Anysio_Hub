<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasUlids;

    public const MODE_MONTHLY = 'monthly';
    public const MODE_YEARLY = 'yearly';

    public const LIMIT_DEMO = 'demo';

    protected $fillable = ['product_id', 'ref_code', 'name', 'price_mode', 'price', 'commission_rate', 'trial_days', 'is_public', 'limits', 'status'];

    protected function casts(): array
    {
        return ['limits' => 'array', 'price' => 'integer', 'commission_rate' => 'integer', 'trial_days' => 'integer', 'is_public' => 'boolean'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Prices per country (PlanPrice::ANY_COUNTRY for everywhere else). Without any, the plan's own price in MYR applies. */
    public function prices(): HasMany
    {
        return $this->hasMany(PlanPrice::class);
    }

    /**
     * What this plan costs for an account in $country: its own country price, else the '*' price,
     * else the plan's price in MYR (PMS plans).
     *
     * @return array{currency: string, amount: int}
     */
    public function priceFor(?string $country): array
    {
        $prices = $this->relationLoaded('prices') ? $this->prices : $this->prices()->get();
        $price = ($country ? $prices->firstWhere('country', strtoupper($country)) : null)
            ?? $prices->firstWhere('country', PlanPrice::ANY_COUNTRY);

        return $price
            ? ['currency' => $price->currency, 'amount' => $price->amount]
            : ['currency' => Money::DEFAULT_CURRENCY, 'amount' => $this->price];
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
