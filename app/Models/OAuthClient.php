<?php

namespace App\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Laravel\Passport\Client;

/**
 * Anysio products are first party: signing in to one never shows a consent screen.
 */
class OAuthClient extends Client
{
    public function skipsAuthorization(Authenticatable $user, array $scopes): bool
    {
        return Product::where('oauth_client_id', $this->getKey())->exists();
    }
}
