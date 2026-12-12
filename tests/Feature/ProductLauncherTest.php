<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** After signing in: the admin picks a product, everyone else goes straight to theirs. */
class ProductLauncherTest extends TestCase
{
    use RefreshDatabase;

    private Product $pms;

    private Product $social;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pms = Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live', 'url' => 'https://pms.test', 'sort_order' => 1]);
        $this->social = Product::create(['key' => 'social', 'name' => 'Anysio Social', 'status' => 'coming_soon', 'sort_order' => 2]);
    }

    public function test_admin_sees_every_anysio_product_and_chooses_one(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Anysio products')
            ->assertSee('Open Anysio PMS')
            ->assertSee('Anysio Social');
    }

    public function test_user_with_one_product_goes_straight_to_it(): void
    {
        $user = User::factory()->create();
        $user->grantProduct($this->pms);

        $this->actingAs($user)->get('/dashboard')->assertRedirect('https://pms.test/auth/hub/redirect');
    }

    public function test_user_only_sees_their_own_products(): void
    {
        $other = Product::create(['key' => 'crm', 'name' => 'Anysio CRM', 'status' => 'live', 'url' => 'https://crm.test']);
        $user = User::factory()->create();
        $user->grantProduct($this->pms);
        $user->grantProduct($other);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()->assertSee('Open Anysio PMS')->assertSee('Open Anysio CRM')->assertDontSee('Anysio Social');
    }

    public function test_user_without_products_is_told_what_to_do(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertOk()->assertSee('Your account has no products yet')->assertDontSee('Open Anysio PMS');
    }
}
