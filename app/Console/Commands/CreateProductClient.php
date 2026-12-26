<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Laravel\Passport\ClientRepository;

/**
 * Links a product to the hub: one OAuth client for sign-in and server calls, plus a webhook secret.
 * Prints the values to put in the product's .env.
 */
class CreateProductClient extends Command
{
    protected $signature = 'hub:product-client {product : Product key, e.g. pms} {--url= : Product base URL, e.g. https://pms.anysio.com} {--webhook-url= : Where the hub sends webhooks, if not <url>/hub/webhook (e.g. http://web-app/hub/webhook in Docker)}';

    protected $description = 'Create the OAuth client and webhook secret a product uses to connect to the hub';

    public function handle(ClientRepository $clients): int
    {
        $product = Product::where('key', $this->argument('product'))->first();
        if (! $product) {
            $this->error('No product with that key. Run the HubSeeder or add it in Admin > Products first.');

            return self::FAILURE;
        }

        $url = rtrim((string) ($this->option('url') ?: $product->url), '/');
        if ($url === '') {
            $this->error('Give the product URL with --url.');

            return self::FAILURE;
        }

        $client = $clients->createAuthorizationCodeGrantClient(
            name: $product->name, redirectUris: [$url.'/auth/hub/callback'], confidential: true,
        );
        // The same client also calls the hub API for itself.
        $client->forceFill(['grant_types' => ['authorization_code', 'refresh_token', 'client_credentials']])->save();

        $secret = Str::random(48);
        $product->update([
            'url' => $url,
            'oauth_client_id' => $client->getKey(),
            'webhook_url' => rtrim((string) ($this->option('webhook-url') ?: $url.'/hub/webhook'), '/'),
            'webhook_secret' => $secret,
        ]);

        $this->info('Add these lines to the '.$product->name.' .env file:');
        $this->line('HUB_URL='.rtrim(config('app.url'), '/'));
        $this->line('HUB_CLIENT_ID='.$client->getKey());
        $this->line('HUB_CLIENT_SECRET='.$client->plainSecret);
        $this->line('HUB_WEBHOOK_SECRET='.$secret);
        $this->warn('The client secret is shown only once. Running this again creates a new client.');

        return self::SUCCESS;
    }
}
