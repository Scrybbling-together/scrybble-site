<?php

namespace Tests\Feature;

use App\Enums\GumroadSubscriptionEnd;
use App\Models\GumroadLicense;
use App\Models\User;
use Generator;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\FakesGumroadApi;
use Tests\TestCase;

class SyncUserControllerTest extends TestCase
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

        $this->gumroadApiRepliesWith([
            'success' => true,
            'uses' => 3,
            'purchase' => [
                'order_number' => 1001,
                'sale_id' => 'sale-abc',
                'subscription_id' => 'sub-xyz',
                'subscription_cancelled_at' => null,
                'subscription_ended_at' => null,
                'subscription_failed_at' => null,
            ],
        ]);

        $this->actingAs($user, 'api')
            ->getJson(route('user.show'))
            ->assertJsonPath('subscription_status.exists', true)
            ->assertJsonPath('subscription_status.licenseInformation.subscription_id', 'sub-xyz')
            ->assertJsonPath('subscription_status.licenseInformation.active', true);
    }

    #[DataProvider('inactiveSubscriptionTimestamps')]
    public function test_user_show_reports_a_subscription_as_inactive(GumroadSubscriptionEnd $end)
    {
        $user = User::factory()
            ->has(GumroadLicense::factory()->valid())
            ->create();

        $this->gumroadApiRepliesWith([
            'success' => true,
            'uses' => 1,
            'purchase' => [
                'order_number' => 1001,
                'sale_id' => 'sale-abc',
                'subscription_id' => 'sub-xyz',
                'subscription_cancelled_at' => null,
                'subscription_ended_at' => null,
                'subscription_failed_at' => null,
                $end->value => '2026-01-01T00:00:00Z',
            ],
        ]);

        $this->actingAs($user, 'api')
            ->getJson(route('user.show'))
            ->assertJsonPath('subscription_status.licenseInformation.active', false);
    }

    public static function inactiveSubscriptionTimestamps(): Generator
    {
        foreach (GumroadSubscriptionEnd::cases() as $end) {
            yield $end->name => [$end];
        }
    }

    public function test_user_show_reports_an_unknown_license_as_not_existing()
    {
        $user = User::factory()
            ->has(GumroadLicense::factory()->valid())
            ->create();

        $this->gumroadApiRepliesWith(new ClientException(
            'Not found',
            new Request('POST', 'licenses/verify'),
            new GuzzleResponse(Response::HTTP_NOT_FOUND),
        ));

        $this->actingAs($user, 'api')
            ->getJson(route('user.show'))
            ->assertStatus(Response::HTTP_OK)
            ->assertJsonPath('subscription_status.exists', false);
    }
}
