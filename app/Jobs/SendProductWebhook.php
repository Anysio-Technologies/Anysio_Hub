<?php

namespace App\Jobs;

use App\Models\Product;
use App\Services\WebhookSigner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pushes one account change to one product. Retried with backoff; products treat events idempotently.
 */
class SendProductWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 6;

    public function __construct(
        public string $productId,
        public string $event,
        public array $data,
        public string $eventId,
        public string $occurredAt,
    ) {}

    public function backoff(): array
    {
        return [10, 60, 300, 900, 3600];
    }

    public function handle(WebhookSigner $signer): void
    {
        $product = Product::find($this->productId);
        if (! $product?->webhook_url || ! $product->webhook_secret) {
            return;
        }

        $body = json_encode([
            'id' => $this->eventId,
            'event' => $this->event,
            'occurred_at' => $this->occurredAt,
            'data' => $this->data,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        // A named user agent: the server firewall refuses Laravel's default "GuzzleHttp" one.
        Http::timeout(10)
            ->withUserAgent('AnysioHub/1.0')
            ->withBody($body, 'application/json')
            ->withHeaders([WebhookSigner::HEADER => $signer->sign($body, $product->webhook_secret)])
            ->post($product->webhook_url)
            ->throw();
    }

    public function failed(\Throwable $e): void
    {
        Log::warning('Product webhook failed', ['product' => $this->productId, 'event' => $this->event, 'error' => $e->getMessage()]);
    }
}
