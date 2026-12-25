<?php

namespace Tests\OpenAPI;

use App\Models\GumroadLicense;
use App\Models\User;
use App\Services\Gumroad\GumroadPurchase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spectator\Spectator;
use Tests\Support\FakesGumroadApi;
use Tests\TestCase;

class UserShowControllerTest extends TestCase
{
    use FakesGumroadApi;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Spectator::using('openapi.yaml');
    }

    public function test_unauthenticated_response_matches_the_spec()
    {
        $this->getJson(route('user.show'))->assertValidResponse(401);
    }

    public function test_account_without_a_license_response_matches_the_spec()
    {
        $this->actingAs(User::factory()->create(), 'api')
            ->getJson(route('user.show'))
            ->assertValidResponse(200);
    }

    public function test_account_with_a_valid_license_response_matches_the_spec()
    {
        $user = User::factory()->has(GumroadLicense::factory()->valid())->create();
        $this->gumroadApiAccepts(new GumroadPurchase(orderNumber: 1001, saleId: 'sale-abc', subscriptionId: null, subscriptionActive: true));

        $this->actingAs($user, 'api')
            ->getJson(route('user.show'))
            ->assertValidResponse(200);
    }

    public function test_account_with_an_unavailable_gumroad_response_matches_the_spec()
    {
        $user = User::factory()->has(GumroadLicense::factory()->valid())->create();
        $this->gumroadApiIsUnavailable();

        $this->actingAs($user, 'api')
            ->getJson(route('user.show'))
            ->assertValidResponse(200);
    }
}
