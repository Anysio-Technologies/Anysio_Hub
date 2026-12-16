<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An invoice or receipt layout a product sent; see DocumentRenderer. */
class DocumentTemplate extends Model
{
    use HasUlids;

    public const CATEGORIES = ['invoice', 'receipt'];

    protected $fillable = ['product_id', 'category', 'title', 'version', 'html', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public static function activeFor(?string $productId, string $category): ?self
    {
        return $productId ? static::query()->where('product_id', $productId)->where('category', $category)->where('is_active', true)->first() : null;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
