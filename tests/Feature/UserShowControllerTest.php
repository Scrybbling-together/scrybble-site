<?php

namespace Tests\Feature;

use App\Models\GumroadLicense;
use App\Models\User;
use App\Services\Gumroad\GumroadPurchase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\FakesGumroadApi;
use Tests\Support\RmApiHostConfig;
use Tests\TestCase;

class UserShowControllerTest extends TestCase
{
    use FakesGumroadApi, RefreshDatabase;

    public function test_user_show_requires_authentication()
    {
        $this->getJson(route('user.show'))
            ->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function test_user_show_returns_the_users_account_details()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'api')
            ->getJson(route('user.show'))
            ->assertStatus(Response::HTTP_OK)
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.name', $user->name)
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonStructure(['user' => ['created_at']]);

        $this->assertSame(['id', 'name', 'email', 'created_at'], array_keys($response->json('user')));
    }

    public function test_user_show_reports_no_subscription_without_a_license()
    {
        $this->actingAs(User::factory()->create(), 'api')
            ->getJson(route('user.show'))
            ->assertJsonPath('subscription_status', null);
    }

    public function test_user_show_reports_the_subscription_of_a_valid_license()
    {
        $user = User::factory()
            ->has(GumroadLicense::factory()->valid()->state(['license' => 'LICENSE-KEY']))
            ->create();

        $this->gumroadApiAccepts(new GumroadPurchase(orderNumber: 1001, saleId: 'sale-abc', subscriptionId: 'sub-xyz', subscriptionActive: true), uses: 3);

        $this->actingAs($user, 'api')
            ->getJson(route('user.show'))
            ->assertJsonPath('subscription_status.exists', true)
            ->assertJsonPath('subscription_status.licenseInformation.uses', 3)
            ->assertJsonPath('subscription_status.licenseInformation.order_number', 1001)
            ->assertJsonPath('subscription_status.licenseInformation.sale_id', 'sale-abc')
            ->assertJsonPath('subscription_status.licenseInformation.subscription_id', 'sub-xyz')
            ->assertJsonPath('subscription_status.licenseInformation.active', true);
    }

    public function test_user_show_reports_an_inactive_subscription()
    {
        $user = User::factory()
            ->has(GumroadLicense::factory()->valid())
            ->create();

        $this->gumroadApiAccepts(new GumroadPurchase(orderNumber: 1001, saleId: 'sale-abc', subscriptionId: 'sub-xyz', subscriptionActive: false));

        $this->actingAs($user, 'api')
            ->getJson(route('user.show'))
            ->assertJsonPath('subscription_status.licenseInformation.active', false);
    }

    public function test_user_show_reports_an_unknown_license_as_not_existing()
    {
        $user = User::factory()
            ->has(GumroadLicense::factory()->valid())
            ->create();

        $this->gumroadApiDoesNotKnowTheLicense();

        $this->actingAs($user, 'api')
            ->getJson(route('user.show'))
            ->assertStatus(Response::HTTP_OK)
            ->assertJsonPath('subscription_status.exists', false);
    }

    public function test_user_show_reports_the_subscription_as_unknown_when_gumroad_is_unavailable()
    {
        $user = User::factory()
            ->has(GumroadLicense::factory()->valid())
            ->create();

        $this->gumroadApiIsUnavailable();

        $this->actingAs($user, 'api')
            ->getJson(route('user.show'))
            ->assertStatus(Response::HTTP_OK)
            ->assertJsonPath('subscription_status.exists', null)
            ->assertJsonPath('user.id', $user->id);
    }

    public function test_user_show_reports_a_null_rmapi_host_when_no_host_is_configured()
    {
        RmApiHostConfig::set($this->app['config'], null);

        $this->actingAs(User::factory()->create(), 'api')
            ->getJson(route('user.show'))
            ->assertStatus(Response::HTTP_OK)
            ->assertJsonPath('rmapi_host', null);
    }

    public function test_user_show_reports_the_configured_rmapi_host()
    {
        RmApiHostConfig::set($this->app['config'], 'https://fake.local/');

        $this->actingAs(User::factory()->create(), 'api')
            ->getJson(route('user.show'))
            ->assertStatus(Response::HTTP_OK)
            ->assertJsonPath('rmapi_host', 'https://fake.local');
    }
}
