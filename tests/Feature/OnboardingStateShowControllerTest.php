<?php

namespace Tests\Feature;

use App\Enums\OnboardingState;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\ConfiguresEnvironment;
use Tests\Support\UserStorageFixture;
use Tests\TestCase;

class OnboardingStateShowControllerTest extends TestCase
{
    use ConfiguresEnvironment;
    use RefreshDatabase;

    public function test_onboarding_state_show_requires_authentication()
    {
        $this->getJson(route('onboarding-state.show'))
            ->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function test_onboarding_state_show_reports_ready_for_a_connected_user()
    {
        $this->environment()->selfHosted();
        $user = User::factory()
            ->withUserStorage(fn (UserStorageFixture $storage) => $storage->connectedToReMarkable())
            ->create();

        $response = $this->actingAs($user, 'api')
            ->getJson(route('onboarding-state.show'))
            ->assertStatus(Response::HTTP_OK);

        $this->assertSame(OnboardingState::Ready->value, $response->json());
    }

    public function test_onboarding_state_show_asks_for_a_one_time_code_before_the_remarkable_is_connected()
    {
        $this->environment()->selfHosted();

        $response = $this->actingAs(User::factory()->create(), 'api')
            ->getJson(route('onboarding-state.show'))
            ->assertStatus(Response::HTTP_OK);

        $this->assertSame(OnboardingState::SetupOneTimeCode->value, $response->json());
    }

    public function test_onboarding_state_show_asks_for_a_one_time_code_again_when_the_authentication_is_incomplete()
    {
        $this->environment()->selfHosted();
        $user = User::factory()
            ->withUserStorage(fn (UserStorageFixture $storage) => $storage->withIncompleteReMarkableAuthentication())
            ->create();

        $response = $this->actingAs($user, 'api')
            ->getJson(route('onboarding-state.show'))
            ->assertStatus(Response::HTTP_OK);

        $this->assertSame(OnboardingState::SetupOneTimeCodeAgain->value, $response->json());
    }

    public function test_onboarding_state_show_asks_for_a_gumroad_license_in_a_commercial_deployment()
    {
        $this->environment()->commercial();

        $response = $this->actingAs(User::factory()->create(), 'api')
            ->getJson(route('onboarding-state.show'))
            ->assertStatus(Response::HTTP_OK);

        $this->assertSame(OnboardingState::SetupGumroad->value, $response->json());
    }
}
