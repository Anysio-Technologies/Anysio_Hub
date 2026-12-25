<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

/**
 * One Anysio account per person. Products keep their own records and link to this id.
 */
class User extends Authenticatable implements MustVerifyEmail, OAuthenticatable
{
    use HasApiTokens, HasFactory, HasUlids, Notifiable;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    /** Where the account's country came from. It is never taken from what the person types. */
    public const COUNTRY_FROM_IP = 'ip';
    public const COUNTRY_FROM_ADMIN = 'admin';

    protected $fillable = ['name', 'email', 'password', 'status'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'passkey_prompted_at' => 'datetime',
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
        ];
    }

    /**
     * Saves where the person is when the account has no country yet (accounts older than country prices),
     * so they are billed at the price they see. A country already saved is never changed here.
     */
    public function rememberCountry(?string $country): void
    {
        if ($this->country === null && $country !== null) {
            // Not mass assignable: it decides the account's prices.
            $this->forceFill(['country' => $country, 'country_source' => self::COUNTRY_FROM_IP])->save();
        }
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function hasPassword(): bool
    {
        return filled($this->password);
    }

    public function passkeys(): HasMany
    {
        return $this->hasMany(PasskeyCredential::class);
    }

    public function organisations(): BelongsToMany
    {
        return $this->belongsToMany(Organisation::class)
            ->using(OrganisationMember::class)
            ->withPivot(['id', 'role'])
            ->withTimestamps();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function subscriptionInvoices(): HasMany
    {
        return $this->hasMany(SubscriptionInvoice::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(LegalConsent::class);
    }

    /** Products this account may open (platform admins may open all of them, see launchableProducts). */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)->withTimestamps();
    }

    /** Give this account access to a product. Safe to call again. */
    public function grantProduct(Product|string $product): void
    {
        $this->products()->syncWithoutDetaching([$product instanceof Product ? $product->getKey() : $product]);
    }

    /**
     * The products this person can open from the hub: every live product for a platform admin,
     * otherwise only the products they were given.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Product>
     */
    public function launchableProducts(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->is_platform_admin
            ? Product::launchable()->get()
            : $this->products()->launchable()->get();
    }

    /** The organisation this person owns, used as the billing company. */
    public function ownedOrganisation(): ?Organisation
    {
        return $this->organisations()->wherePivot('role', OrganisationMember::ROLE_OWNER)->oldest('organisation_user.created_at')->first();
    }
}
