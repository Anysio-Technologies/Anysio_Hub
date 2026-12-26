<?php

namespace App\Services;

use App\Models\LegalConsent;
use App\Models\LegalDocument;
use App\Models\Organisation;
use App\Models\OrganisationMember;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly PlanCodeService $planCodes,
    ) {}

    /**
     * @param  array{name: string, email: string, password: string, company_name?: ?string, plan?: ?Plan, plan_code?: ?string, product?: ?Product, reference?: ?string, label?: ?string, account_role?: ?string, country?: ?string}  $data
     *     plan_code: a package code (PlanCodeService) for $data['product']; used instead of plan when given.
     *     country: worked out from the sign-up IP address (App\Services\Geo\IpCountry), never typed by the person.
     */
    public function register(array $data, ?string $ipAddress = null): User
    {
        return DB::transaction(function () use ($data, $ipAddress) {
            $user = User::create([
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'password' => $data['password'],
                'status' => User::STATUS_ACTIVE,
            ]);
            if (filled($data['country'] ?? null)) {
                // Not mass assignable: it decides the account's prices.
                $user->forceFill(['country' => $data['country'], 'country_source' => User::COUNTRY_FROM_IP])->save();
            }

            $this->recordConsents($user, $ipAddress);

            $organisation = null;
            if (filled($data['company_name'] ?? null)) {
                $organisation = Organisation::create(['name' => $data['company_name'], 'email' => $user->email]);
                $organisation->users()->attach($user->id, ['role' => OrganisationMember::ROLE_OWNER]);
            }

            if (filled($data['plan_code'] ?? null)) {
                $this->planCodes->redeem($user, $data['plan_code'], $data['product'] ?? null, [
                    'account_role' => $data['account_role'] ?? null,
                    'organisation' => $organisation,
                    'reference' => $data['reference'] ?? '',
                    'label' => $data['label'] ?? null,
                    'ip_address' => $ipAddress,
                ]);
            } elseif ($plan = $data['plan'] ?? null) {
                $this->subscriptions->subscribe($user, $plan, $data['account_role'] ?? null, $organisation);
            }

            return $user;
        });
    }

    public function recordConsents(User $user, ?string $ipAddress = null): void
    {
        foreach (LegalDocument::current() as $document) {
            LegalConsent::firstOrCreate(
                ['user_id' => $user->id, 'legal_document_id' => $document->id],
                ['agreed_at' => now(), 'ip_address' => $ipAddress],
            );
        }
    }
}
