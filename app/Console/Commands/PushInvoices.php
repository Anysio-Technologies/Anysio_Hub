<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\SubscriptionInvoice;
use App\Services\ProductWebhookService;
use App\Support\AccountPayload;
use Illuminate\Console\Command;

/**
 * Sends every subscription invoice of a product to that product once, for example after `hub:import-pms`
 * or when the product's webhook was down. Later changes are sent by themselves.
 */
class PushInvoices extends Command
{
    protected $signature = 'hub:push-invoices {product=pms : Product key}';

    protected $description = 'Send all subscription invoices of a product to it (invoice.updated webhooks)';

    public function handle(ProductWebhookService $webhooks): int
    {
        $product = Product::where('key', $this->argument('product'))->first();
        if (! $product?->webhook_url) {
            $this->error('That product does not exist or has no webhook URL.');

            return self::FAILURE;
        }

        $count = 0;
        SubscriptionInvoice::with(['subscription.product', 'payments'])
            ->whereHas('subscription', fn ($q) => $q->where('product_id', $product->id))
            ->chunkById(200, function ($invoices) use ($webhooks, $product, &$count) {
                foreach ($invoices as $invoice) {
                    $webhooks->dispatch('invoice.updated', AccountPayload::invoice($invoice), $product);
                    $count++;
                }
            });
        $this->info("Queued {$count} invoice(s) for {$product->name}. The queue worker sends them.");

        return self::SUCCESS;
    }
}
