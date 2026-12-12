<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class LegalDocument extends Model
{
    use HasUlids;

    public const TYPE_TERMS = 'terms';
    public const TYPE_PRIVACY = 'privacy';

    protected $fillable = ['type', 'title', 'body', 'published_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /** @return \Illuminate\Support\Collection<int, self> the newest published terms and privacy policy */
    public static function current(): \Illuminate\Support\Collection
    {
        return collect([self::TYPE_TERMS, self::TYPE_PRIVACY])
            ->map(fn (string $type) => self::published()->where('type', $type)->latest('published_at')->first())
            ->filter()
            ->values();
    }
}
