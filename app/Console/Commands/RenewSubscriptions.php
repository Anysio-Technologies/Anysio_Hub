<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class RenewSubscriptions extends Command
{
    protected $signature = 'subscriptions:renew';

    protected $description = 'Issue renewal invoices near the end date and pause subscriptions whose paid period is over';

    public function handle(SubscriptionService $billing): int
    {
        $issued = 0;
        Subscription::whereIn('status', Subscription::ACCESS_STATUSES)
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<=', today()->addDays(config('hub.renewal_notice_days')))
            ->with('plan')
            ->chunkById(200, function ($subscriptions) use ($billing, &$issued) {
                foreach ($subscriptions as $subscription) {
                    $issued += $billing->processRenewal($subscription) ? 1 : 0;
                }
            });

        $this->info("Checked renewals; {$issued} subscription(s) have an open invoice.");

        return self::SUCCESS;
    }
}
