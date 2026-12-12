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

    public function limit(string $key, int $default = 0): int
    {
        return (int) ($this->limits[$key] ?? $default);
    }
}
