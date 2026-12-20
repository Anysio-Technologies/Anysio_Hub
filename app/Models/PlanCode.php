<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A package code Anysio issues to one customer or a campaign (AW-7KQ4-M9XD). Unlike a plan's own
 * ref_code it can be single use, expire, be tied to an email or a country, and carry a special
 * price or a longer free trial. Rules live in App\Services\PlanCodeService.
 */
class PlanCode extends Model
{
    use HasUlids;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_DISABLED = 'disabled';

    /** Crockford base32 without I, L, O, U, so codes read aloud or typed by hand are not confused. */
    public const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    protected $fillable = [
        'code', 'plan_id', 'country', 'email', 'price', 'discount_rate', 'trial_days', 'max_uses',
        'starts_at', 'expires_at', 'status', 'note', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer', 'discount_rate' => 'integer', 'trial_days' => 'integer',
            'max_uses' => 'integer', 'uses' => 'integer', 'starts_at' => 'datetime', 'expires_at' => 'datetime',
        ];
    }

    /** A new random code such as AW-7KQ4-M9XD (8 random characters, about 40 bits). */
    public static function generateCode(string $prefix = 'AW'): string
    {
        $random = '';
        for ($i = 0; $i < 8; $i++) {
            $random .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return strtoupper($prefix).'-'.substr($random, 0, 4).'-'.substr($random, 4);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(PlanCodeRedemption::class);
    }

    /** Usable now: active, started, not expired and not used up. Email and country are checked per person. */
    public function isUsable(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && ($this->starts_at === null || $this->starts_at->lte(now()))
            && ($this->expires_at === null || $this->expires_at->gt(now()))
            && ($this->max_uses === null || $this->uses < $this->max_uses);
    }
}
