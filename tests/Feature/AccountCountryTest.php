<?php

namespace Tests\Feature;

use App\Models\OAuthClient;
use App\Models\Product;
use App\Models\User;
use App\Services\Geo\IpCountry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** The account's country decides its prices, so it comes from the sign-up IP address and only an admin can change it. */
class AccountCountryTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_up_saves_the_country_of_the_ip_address_not_one_sent_in_the_form(): void
    {
        $this->fakeIpCountries(['175.140.1.1' => 'MY']);
        Product::create(['key' => 'demoapp', 'name' => 'Demo App', 'status' => 'live']);

        $this->withServerVariables(['REMOTE_ADDR' => '175.140.1.1'])->get('/register/demoapp')->assertOk()->assertSee('Malaysia');

        $this->withServerVariables(['REMOTE_ADDR' => '175.140.1.1'])->post('/register', [
            'name' => 'Ali', 'email' => 'ali@example.com', 'password' => 'password123',
            'password_confirmation' => 'password123', 'terms' => '1', 'country' => 'IN',
        ]);

        $user = User::where('email', 'ali@example.com')->firstOrFail();
        $this->assertSame('MY', $user->country);
        $this->assertSame(User::COUNTRY_FROM_IP, $user->country_source);
    }

    public function test_an_unknown_location_leaves_the_country_empty(): void
    {
        $this->fakeIpCountries([]);

        $this->post('/register', [
            'name' => 'Ali', 'email' => 'ali@example.com', 'password' => 'password123',
            'password_confirmation' => 'password123', 'terms' => '1',
        ]);

        $this->assertNull(User::where('email', 'ali@example.com')->value('country'));
    }

    public function test_a_product_sign_up_uses_the_customers_ip_address_it_sends(): void
    {
        Http::fake();
        $this->fakeIpCountries(['81.2.69.1' => 'GB']);
        $client = OAuthClient::forceCreate(['name' => 'Anysio Web', 'secret' => 's', 'redirect_uris' => [], 'grant_types' => ['client_credentials'], 'revoked' => false]);
        Product::create(['key' => 'web', 'name' => 'Anysio Web', 'status' => 'live', 'oauth_client_id' => $client->id]);
        Passport::actingAsClient($client, ['accounts']);

        $this->postJson('/api/v1/accounts/register', [
            'name' => 'Jo', 'email' => 'jo@example.com', 'password' => 'password123', 'terms_accepted' => true,
            'ip_address' => '81.2.69.1', 'country' => 'MY',
        ])->assertCreated()->assertJsonPath('user.country', 'GB');

        $this->postJson('/api/v1/accounts/register', [
            'name' => 'Bad', 'email' => 'bad@example.com', 'password' => 'password123', 'terms_accepted' => true, 'ip_address' => 'not-an-ip',
        ])->assertUnprocessable()->assertJsonValidationErrors('ip_address');
    }

    public function test_only_an_admin_changes_the_country(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['country' => 'MY', 'country_source' => User::COUNTRY_FROM_IP])->save();
        $form = ['name' => $user->name, 'email' => $user->email, 'status' => 'active', 'country' => 'SG'];

        $this->actingAs($user)->patch(route('admin.users.update', $user), $form)->assertForbidden();
        $this->assertSame('MY', $user->fresh()->country);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.show', $user))->assertOk()->assertSee('Singapore (SG)');
        $this->patch(route('admin.users.update', $user), $form)->assertSessionHasNoErrors();
        $this->assertSame('SG', $user->fresh()->country);
        $this->assertSame(User::COUNTRY_FROM_ADMIN, $user->fresh()->country_source);

        $this->patch(route('admin.users.update', $user), ['country' => 'sgp'] + $form)->assertSessionHasErrors('country');
    }

    public function test_lookups_skip_private_addresses_and_accept_only_country_codes(): void
    {
        $lookup = new IpCountry;
        $this->assertNull($lookup->forIp('192.168.1.10'));
        $this->assertNull($lookup->forIp('127.0.0.1'));
        $this->assertNull($lookup->forIp('not an ip'));
        $this->assertSame('MY', IpCountry::normalise('my'));
        $this->assertNull(IpCountry::normalise('XX'));
        $this->assertNull(IpCountry::normalise('<script>'));
    }

    public function test_local_development_uses_the_configured_country_for_private_addresses_only(): void
    {
        config(['hub.geo_local_country' => 'my', 'hub.geoip.database' => '/nonexistent.mmdb']);
        $lookup = new IpCountry;
        $request = fn (string $ip) => \Illuminate\Http\Request::create('/', 'GET', server: ['REMOTE_ADDR' => $ip]);

        $this->assertSame('MY', $lookup->forRequest($request('172.18.0.1')), 'Docker');
        $this->assertSame('MY', $lookup->forRequest($request('127.0.0.1')), 'localhost');
        $this->assertNull($lookup->forRequest($request('8.8.8.8')), 'A public address is never given the local country.');

        config(['hub.geo_local_country' => null]);
        $this->assertNull($lookup->forRequest($request('172.18.0.1')));

        config(['hub.geo_local_country' => 'MY']);
        $this->app->detectEnvironment(fn () => 'production');
        $this->assertNull($lookup->forRequest($request('172.18.0.1')), 'Never in production.');
    }

    public function test_a_bad_database_download_keeps_the_current_file(): void
    {
        $path = storage_path('framework/testing/geoip/country.mmdb');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, 'current');
        config(['hub.geoip.database' => $path, 'hub.geoip.download_url' => 'https://example.test/db-{year}-{month}.mmdb.gz']);
        Http::fake(['example.test/*' => Http::response('not a database')]);

        $this->artisan('hub:geoip-update')->assertFailed();

        $this->assertSame('current', File::get($path));
        $this->assertFileDoesNotExist($path.'.new');
        File::deleteDirectory(dirname($path));
    }
}
