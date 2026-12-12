<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use App\Notifications\ProductAccessGranted;
use App\Notifications\SetPasswordInvitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

/**
 * Products ask the hub for a login for someone they manage (a tenant, owner or staff member).
 * One email is one account: an existing account is linked, never duplicated.
 */
class InvitationService
{
    public function invite(Product $product, string $email, string $name, bool $notify = true): User
    {
        $email = mb_strtolower(trim($email));

        [$user, $created] = DB::transaction(function () use ($email, $name) {
            $user = User::where('email', $email)->lockForUpdate()->first();
            if ($user) {
                return [$user, false];
            }

            $user = User::create(['name' => $name, 'email' => $email, 'status' => User::STATUS_ACTIVE]);

            return [$user, true];
        });

        $user->grantProduct($product);

        if ($notify && $user->isActive()) {
            if ($user->hasPassword()) {
                $user->notify(new ProductAccessGranted($product));
            } else {
                // Setting the password through the emailed link also proves the address.
                $user->notify(new SetPasswordInvitation($product, Password::broker()->createToken($user)));
            }
        }

        return $user->setAttribute('was_created', $created);
    }
}
