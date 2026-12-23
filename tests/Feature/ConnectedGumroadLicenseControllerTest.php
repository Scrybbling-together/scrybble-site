<?php

namespace Tests\Feature;

use App\Enums\OnboardingState;
use App\Models\GumroadLicense;
use App\Models\User;
use App\Services\GumroadApi;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Tests\TestCase;

class ConnectedGumroadLicenseControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_gumroad_license_requires_authentication()
    {
        $this->postJson(route('gumroad.license'), ['license' => 'abc'])->assertUnauthorized();
    }

    public function test_gumroad_license_connects_a_valid_license_and_returns_the_new_state()
    {
        $user = User::factory()->create();
        $this->gumroadReplies(['success' => true]);

        $this->actingAs($user, 'api')
            ->postJson(route('gumroad.license'), ['license' => 'abc'])
            ->assertOk()
            ->assertExactJson(['newState' => OnboardingState::SetupOneTimeCode->value]);

        $this->assertTrue($user->gumroadLicense()->where('license', 'abc')->where('valid', true)->exists());
    }

    public function test_gumroad_license_rejects_a_second_license_when_one_is_already_connected()
    {
        $user = User::factory()->has(GumroadLicense::factory()->valid())->create();
        $this->gumroadReplies(['success' => true]);

        $this->actingAs($user, 'api')
            ->postJson(route('gumroad.license'), ['license' => 'abc'])
            ->assertStatus(HttpResponse::HTTP_UNPROCESSABLE_ENTITY)
            ->assertExactJson(['error' => 'A license is already connected']);
    }

    private function gumroadReplies(array $body): void
    {
        $api = $this->createMock(GumroadApi::class);
        $api->method('verifyLicense')->willReturn(new Response(200, [], json_encode($body)));
        $this->app->instance(GumroadApi::class, $api);
    }
}
