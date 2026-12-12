<?php

namespace App\Services;

use App\Jobs\SendProductWebhook;
use App\Models\Product;
use Illuminate\Support\Str;

class ProductWebhookService
{
    /** Queue an event for one product, or for every product that has a webhook when none is given. */
    public function dispatch(string $event, array $data, ?Product $product = null): void
    {
        $products = $product
            ? collect([$product])
            : Product::whereNotNull('webhook_url')->get();

        $eventId = (string) Str::ulid();
        $occurredAt = now()->toIso8601String();

        foreach ($products as $target) {
            if ($target->webhook_url) {
                SendProductWebhook::dispatch($target->id, $event, $data, $eventId, $occurredAt)->afterCommit();
            }
        }
    }
}
