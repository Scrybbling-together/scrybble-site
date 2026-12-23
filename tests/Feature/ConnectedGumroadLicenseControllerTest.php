<?php

namespace Tests\Feature;

use App\Enums\OnboardingState;
use App\Models\GumroadLicense;
use App\Models\User;
use App\Services\GumroadApi;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Tests\TestCase;
use Throwable;

class ConnectedGumroadLicenseControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_gumroad_license_requires_authentication()
    {
        $this->postJson(route('gumroad.license.connect'), ['license' => 'abc'])->assertUnauthorized();
    }

    public function test_gumroad_license_connects_a_valid_license_and_returns_the_new_state()
    {
        $user = User::factory()->create();
        $this->gumroadApiRepliesWith(['success' => true]);

        $this->actingAs($user, 'api')
            ->postJson(route('gumroad.license.connect'), ['license' => 'abc'])
            ->assertOk()
            ->assertExactJson(['newState' => OnboardingState::SetupOneTimeCode->value]);

        $this->assertTrue($user->gumroadLicense()->where('license', 'abc')->where('valid', true)->exists());
    }

    public function test_gumroad_license_rejects_a_second_license_when_one_is_already_connected()
    {
        $user = User::factory()->has(GumroadLicense::factory()->valid())->create();
        $this->gumroadApiRepliesWith(['success' => true]);

        $this->actingAs($user, 'api')
            ->postJson(route('gumroad.license.connect'), ['license' => 'abc'])
            ->assertStatus(HttpResponse::HTTP_UNPROCESSABLE_ENTITY)
            ->assertExactJson(['error' => 'A license is already connected']);
    }

    public function test_gumroad_license_rejects_a_license_gumroad_does_not_know()
    {
        $this->gumroadApiRepliesWith(new RequestException('Not found', new Request('POST', 'licenses/verify')));

        $this->actingAs(User::factory()->create(), 'api')
            ->postJson(route('gumroad.license.connect'), ['license' => 'abc'])
            ->assertStatus(HttpResponse::HTTP_UNPROCESSABLE_ENTITY)
            ->assertExactJson(['error' => 'License "abc" not found, did you fill it in correctly?']);
    }

    public function test_gumroad_license_reports_a_gumroad_api_error_when_the_reply_is_not_json()
    {
        $this->gumroadApiRepliesWith('not json');

        $this->actingAs(User::factory()->create(), 'api')
            ->postJson(route('gumroad.license.connect'), ['license' => 'abc'])
            ->assertStatus(HttpResponse::HTTP_SERVICE_UNAVAILABLE)
            ->assertExactJson(['error' => 'Gumroad API error']);
    }

    public function test_gumroad_license_rejects_a_license_gumroad_does_not_accept()
    {
        $user = User::factory()->create();
        $this->gumroadApiRepliesWith(['success' => false]);

        $this->actingAs($user, 'api')
            ->postJson(route('gumroad.license.connect'), ['license' => 'abc'])
            ->assertStatus(HttpResponse::HTTP_UNPROCESSABLE_ENTITY)
            ->assertExactJson(['error' => 'Gumroad did not accept the license']);

        $this->assertFalse($user->gumroadLicense()->exists());
    }

    private function gumroadApiRepliesWith(array|string|Throwable $reply): void
    {
        $api = $this->createMock(GumroadApi::class);
        $stub = $api->method('verifyLicense');
        $reply instanceof Throwable
            ? $stub->willThrowException($reply)
            : $stub->willReturn(new Response(200, [], is_array($reply) ? json_encode($reply) : $reply));
        $this->app->instance(GumroadApi::class, $api);
    }
}
