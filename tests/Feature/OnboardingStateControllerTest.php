<?php

namespace Tests\Feature;

use App\Enums\DeploymentEnvironment;
use App\Enums\OnboardingState;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\UserStorageFixture;
use Tests\TestCase;

class OnboardingStateControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_onboarding_state_show_requires_authentication()
    {
        $this->getJson(route('onboarding-state.show'))
            ->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function test_onboarding_state_show_reports_ready_for_a_connected_user()
    {
        config(['scrybble.deployment_environment' => DeploymentEnvironment::SelfHosted->value]);
        $user = User::factory()
            ->withUserStorage(fn (UserStorageFixture $storage) => $storage->connectedToReMarkable())
            ->create();

        $response = $this->actingAs($user, 'api')
            ->getJson(route('onboarding-state.show'))
            ->assertStatus(Response::HTTP_OK);

        $this->assertSame(OnboardingState::Ready->value, $response->json());
    }
}
