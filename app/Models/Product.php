<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasUlids;

    public const STATUS_LIVE = 'live';
    public const STATUS_COMING_SOON = 'coming_soon';
    public const STATUS_HIDDEN = 'hidden';

    protected $fillable = [
        'key', 'name', 'tagline', 'description', 'url', 'status', 'sort_order', 'oauth_client_id', 'webhook_url', 'webhook_secret', 'document_issuer',
    ];

    protected $hidden = ['webhook_secret'];

    protected function casts(): array
    {
        return ['webhook_secret' => 'encrypted', 'sort_order' => 'integer', 'document_issuer' => 'array'];
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', '!=', self::STATUS_HIDDEN)->orderBy('sort_order')->orderBy('name');
    }

    /** Live products that have an address to sign in to. */
    public function scopeLaunchable(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_LIVE)->whereNotNull('url')->orderBy('sort_order')->orderBy('name');
    }

    /** Accounts that may open this product. */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function isLive(): bool
    {
        return $this->status === self::STATUS_LIVE;
    }

    /** The page that starts single sign-on into the product. */
    public function launchUrl(): ?string
    {
        return $this->url ? rtrim($this->url, '/').'/auth/hub/redirect' : null;
    }
}
