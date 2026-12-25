<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\TrialClaim;
use App\Models\User;
use App\Support\TrialIdentifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Stops a second free trial for the same business through a new account. Nothing is decided by IP address:
 * people in one office or on one shop Wi-Fi are separate customers.
 */
class TrialGuard
{
    /** True when another account with the same mailbox (name+1@, or dots in Gmail) already had this product's trial. */
    public function mailboxHadTrial(User $user, string $productId): bool
    {
        return $this->usedByOthers($user->id, $productId, $this->hashes([TrialIdentifier::ACCOUNT_EMAIL => [$user->email]])) !== [];
    }

    public function rememberMailbox(Subscription $subscription): void
    {
        $this->remember($subscription, $this->hashes([TrialIdentifier::ACCOUNT_EMAIL => [$subscription->user->email]]));
    }

    /**
     * Called by a product before something goes live. Remembers the identifiers for this account, unless the
     * subscription is in its free trial and another account already used one of them.
     *
     * @param  array<string, list<string>>  $identifiers  values by TrialIdentifier type
     * @return list<string> the types another account used; empty when it may go live
     */
    public function claim(Subscription $subscription, array $identifiers): array
    {
        $hashes = $this->hashes($identifiers);

        return DB::transaction(function () use ($subscription, $hashes) {
            $subscription = Subscription::whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            $checked = $subscription->isTrialing() && $subscription->trial_check !== Subscription::TRIAL_ALLOWED;

            $used = $checked ? $this->usedByOthers($subscription->user_id, $subscription->product_id, $hashes) : [];
            if ($used === []) {
                $this->remember($subscription, $hashes);
                // Asked again after saving, reading the latest rows: two accounts going live at the same moment can't both be first.
                $used = $checked ? $this->usedByOthers($subscription->user_id, $subscription->product_id, $hashes, latest: true) : [];
            }
            if ($used !== [] && $subscription->trial_check !== Subscription::TRIAL_REFUSED) {
                $subscription->update(['trial_check' => Subscription::TRIAL_REFUSED]);
            }

            return $used;
        });
    }

    /** @return list<string> */
    private function usedByOthers(string $userId, string $productId, array $hashes, bool $latest = false): array
    {
        if ($hashes === []) {
            return [];
        }

        return TrialClaim::where('product_id', $productId)
            // No user left: the account was deleted, so it was not this one.
            ->where(fn (Builder $query) => $query->whereNull('user_id')->orWhere('user_id', '!=', $userId))
            ->where(function (Builder $query) use ($hashes) {
                foreach ($hashes as [$type, $hash]) {
                    $query->orWhere(fn (Builder $q) => $q->where('type', $type)->where('value_hash', $hash));
                }
            })
            ->when($latest, fn (Builder $query) => $query->sharedLock())
            ->pluck('type')->unique()->sort()->values()->all();
    }

    private function remember(Subscription $subscription, array $hashes): void
    {
        // The first account to use something keeps it: rows that exist already are left as they are.
        TrialClaim::fillAndInsertOrIgnore(array_map(fn (array $hash) => [
            'product_id' => $subscription->product_id, 'type' => $hash[0], 'value_hash' => $hash[1],
            'user_id' => $subscription->user_id, 'subscription_id' => $subscription->id,
        ], $hashes));
    }

    /** @return list<array{0: string, 1: string}> */
    private function hashes(array $identifiers): array
    {
        $hashes = [];
        foreach ($identifiers as $type => $values) {
            foreach ($values as $value) {
                $hash = TrialIdentifier::hash($type, (string) $value);
                if ($hash !== null) {
                    $hashes[$hash] = [$type, $hash];
                }
            }
        }

        return array_values($hashes);
    }
}
