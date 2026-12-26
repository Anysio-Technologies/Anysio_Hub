<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    use HasUlids;

    public const STATUS_PENDING = 'pending';
    public const STATUS_TRIALING = 'trialing';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [self::STATUS_PENDING, self::STATUS_TRIALING, self::STATUS_ACTIVE, self::STATUS_CANCELLED];

    /** Statuses that let the person in while end_date has not passed. */
    public const ACCESS_STATUSES = [self::STATUS_TRIALING, self::STATUS_ACTIVE];

    /** trial_check: another account already used this business's details; or an admin allowed the trial anyway. */
    public const TRIAL_REFUSED = 'refused';
    public const TRIAL_ALLOWED = 'allowed';

    protected $attributes = ['reference' => '', 'currency' => 'MYR'];

    protected $fillable = [
        'product_id', 'plan_id', 'plan_code_id', 'user_id', 'organisation_id', 'reference', 'label', 'country',
        'currency', 'price', 'account_role', 'status', 'start_date', 'end_date', 'trial_ends_at', 'trial_check',
        'discount_rate', 'extra_quantity', 'features',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'trial_ends_at' => 'date',
            'price' => 'integer',
            'discount_rate' => 'integer',
            'extra_quantity' => 'integer',
            'features' => 'array',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SubscriptionInvoice::class);
    }

    public function hasFeature(string $key): bool
    {
        return in_array($key, $this->features ?? [], true);
    }

    public function planCode(): BelongsTo
    {
        return $this->belongsTo(PlanCode::class);
    }

    /**
     * Access is granted while active or in the free trial, and not past its end date (open ended
     * when null). During a trial end_date is the last free day + 1, the same as trial_ends_at.
     */
    public function grantsAccess(): bool
    {
        return in_array($this->status, self::ACCESS_STATUSES, true)
            && ($this->end_date === null || $this->end_date->gt(today()));
    }

    public function isTrialing(): bool
    {
        return $this->status === self::STATUS_TRIALING;
    }

    /** In a trial that was refused (TrialGuard): paying starts the paid period at once, with no free days left over. */
    public function isTrialRefused(): bool
    {
        return $this->isTrialing() && $this->trial_check === self::TRIAL_REFUSED;
    }

    /** Where an Anysio admin manages it inside the product (hub.product_admin_paths), e.g. the website of Anysio Web. */
    public function productAdminUrl(): ?string
    {
        $path = config('hub.product_admin_paths.'.$this->product->key);

        return $path && $this->reference !== '' && $this->product->url
            ? rtrim($this->product->url, '/').str_replace('{reference}', rawurlencode($this->reference), $path)
            : null;
    }

    /** What each period costs before any discount: the price agreed at sign-up, else the plan's. */
    public function periodPrice(): int
    {
        return $this->price ?? $this->plan?->price ?? 0;
    }
}
