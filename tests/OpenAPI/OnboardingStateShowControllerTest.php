<?php

namespace Tests\OpenAPI;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spectator\Spectator;
use Tests\Support\ConfiguresEnvironment;
use Tests\TestCase;

class OnboardingStateShowControllerTest extends TestCase
{
    use ConfiguresEnvironment;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Spectator::using('openapi.yaml');
    }

    public function test_unauthenticated_response_matches_the_spec()
    {
        $this->getJson(route('onboarding-state.show'))->assertValidResponse(401);
    }

    public function test_onboarding_state_response_matches_the_spec()
    {
        $this->environment()->selfHosted();

        $this->actingAs(User::factory()->create(), 'api')
            ->getJson(route('onboarding-state.show'))
            ->assertValidResponse(200);
    }
}
