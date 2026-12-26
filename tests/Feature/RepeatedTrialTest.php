<?php

namespace Tests\Feature;

use App\Models\OAuthClient;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\TrialClaim;
use App\Models\User;
use App\Services\PlanCodeService;
use App\Services\SubscriptionService;
use App\Support\TrialIdentifier;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** One free month per business: opening a new account must not start it again. */
class RepeatedTrialTest extends TestCase
{
    use RefreshDatabase;

    private const SHOP = ['host' => ['ali-bakery.anysio.com'], 'phone' => ['+60123456789'], 'email' => ['hello@alibakery.my']];

    private Product $web;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->seed(ProductSeeder::class);
        $client = OAuthClient::forceCreate(['name' => 'Anysio Web', 'secret' => 's', 'redirect_uris' => [], 'grant_types' => ['client_credentials'], 'revoked' => false]);
        $this->web = Product::where('key', 'web')->firstOrFail();
        $this->web->update(['oauth_client_id' => $client->id]);
        Passport::actingAsClient($client, ['accounts']);
    }

    private function join(string $email): Subscription
    {
        $user = User::factory()->create(['email' => $email]);
        $user->forceFill(['country' => 'MY'])->save();

        return app(PlanCodeService::class)->redeem($user, 'WEB-MONTHLY', $this->web, ['reference' => 'site_'.$user->id]);
    }

    private function goLive(Subscription $subscription, array $identifiers): TestResponse
    {
        return $this->postJson("/api/v1/accounts/{$subscription->user_id}/subscriptions/{$subscription->id}/trial-claims", ['identifiers' => $identifiers]);
    }

    public function test_a_new_account_cannot_go_live_with_the_same_business_in_its_free_month(): void
    {
        $first = $this->join('ali@example.com');
        $this->goLive($first, self::SHOP)->assertOk()->assertExactJson(['allowed' => true, 'matched' => []]);
        $this->goLive($first, self::SHOP)->assertJsonPath('allowed', true);

        $second = $this->join('new@example.com');
        $this->assertTrue($second->isTrialing(), 'They can still design.');
        $this->goLive($second, ['host' => ['www.ali-bakery.anysio.com']])->assertJson(['allowed' => false, 'matched' => ['host']]);
        $this->goLive($second, ['host' => ['other.anysio.com'], 'phone' => ['+60 12-345 6789']])->assertJson(['allowed' => false, 'matched' => ['phone']]);
        $this->assertTrue($second->fresh()->isTrialRefused());
        $this->assertDatabaseMissing('trial_claims', ['value_hash' => TrialIdentifier::hash('host', 'other.anysio.com')]);

        // A different business is not affected.
        $this->goLive($this->join('siti@example.com'), ['host' => ['siti.anysio.com'], 'phone' => ['+60198765432']])->assertJsonPath('allowed', true);
    }

    public function test_it_is_remembered_after_the_first_account_is_deleted_and_without_plain_details(): void
    {
        $first = $this->join('ali@example.com');
        $this->goLive($first, self::SHOP);
        $this->assertStringNotContainsString('123456789', TrialClaim::all()->toJson());
        $user = $first->user;
        $first->delete();
        $user->delete();

        $this->goLive($this->join('new@example.com'), self::SHOP)->assertJson(['allowed' => false, 'matched' => ['email', 'host', 'phone']]);
    }

    public function test_paying_early_lets_it_go_live_and_starts_the_paid_month_at_once(): void
    {
        $this->goLive($this->join('ali@example.com'), self::SHOP);
        $second = $this->join('new@example.com');
        $this->goLive($second, self::SHOP);

        $url = "/api/v1/accounts/{$second->user_id}/subscriptions/{$second->id}/invoice";
        $id = $this->postJson($url)->assertOk()->assertJsonPath('invoice.total_amount', 25000)->json('invoice.id');
        $this->postJson($url)->assertJsonPath('invoice.id', $id);

        app(SubscriptionService::class)->recordPayment($second->invoices()->sole(), User::factory()->admin()->create(), 25000, 'bank_transfer', 'R1');
        $second->refresh();
        $this->assertSame(Subscription::STATUS_ACTIVE, $second->status);
        $this->assertTrue($second->end_date->isSameDay(today()->addMonth()), 'No free days on top of the paid month.');
        $this->goLive($second, self::SHOP)->assertJsonPath('allowed', true);
        $this->postJson($url)->assertUnprocessable();
    }

    public function test_the_same_mailbox_gets_no_second_free_month(): void
    {
        $this->join('ali.baba@gmail.com');

        $again = $this->join('alibaba+2@gmail.com');
        $this->assertSame(Subscription::STATUS_PENDING, $again->status);
        $this->assertSame(1, $again->invoices()->count());
        $this->assertTrue($this->join('ali.baba@example.com')->isTrialing());
    }

    public function test_an_admin_can_allow_a_genuine_customer(): void
    {
        $this->goLive($this->join('ali@example.com'), self::SHOP);
        $second = $this->join('new@example.com');
        $this->goLive($second, self::SHOP)->assertJsonPath('allowed', false);

        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('admin.subscriptions.edit', $second))->assertOk()->assertSee('Stopped going live');
        $form = ['plan_id' => $second->plan_id, 'status' => 'trialing', 'discount_rate' => 0, 'extra_quantity' => 0,
            'start_date' => $second->start_date->toDateString(), 'end_date' => $second->end_date->toDateString()];
        $this->put(route('admin.subscriptions.update', $second), $form + ['trial_allowed' => '1'])->assertSessionHasNoErrors();

        $this->goLive($second, self::SHOP)->assertJsonPath('allowed', true);
    }

    public function test_only_the_products_own_subscriptions_and_known_details_are_accepted(): void
    {
        $first = $this->join('ali@example.com');
        $other = User::factory()->create();

        $this->postJson("/api/v1/accounts/{$other->id}/subscriptions/{$first->id}/trial-claims", ['identifiers' => self::SHOP])->assertNotFound();
        $this->postJson("/api/v1/accounts/{$other->id}/subscriptions/{$first->id}/invoice")->assertNotFound();
        $this->goLive($first, ['account_email' => ['someone@example.com']])->assertUnprocessable();
    }
}
