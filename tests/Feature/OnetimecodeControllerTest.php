<?php

namespace Tests\Feature;

use App\Enums\OnboardingState;
use App\Helpers\UserStorage;
use App\Models\User;
use App\Services\RMapi;
use App\Services\RMapiProcessOutput;
use App\Services\RMapiProcessRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class OnetimecodeControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_remarkable_connect_requires_authentication()
    {
        $this->postJson(route('remarkable.connect'))->assertUnauthorized();
    }

    public function test_remarkable_connect_returns_the_new_onboarding_state()
    {
        Event::fake();
        $user = User::factory()->create();
        $this->fakeRMapiOutput($user, RMapi::OUTPUT_REFRESHING);
        // What the rmapi binary writes when it accepts the code.
        UserStorage::get($user)->put('.rmapi-auth', "devicetoken: \"test-device-token\"\nusertoken: \"test-user-token\"");

        $this->actingAs($user, 'api')
            ->postJson(route('remarkable.connect'), ['code' => 'abcdefgh'])
            ->assertOk()
            ->assertExactJson(['newState' => OnboardingState::Ready->value]);
    }

    private function fakeRMapiOutput(User $user, string $output): void
    {
        $runner = $this->createMock(RMapiProcessRunner::class);
        $runner->method('run')->willReturn(new RMapiProcessOutput(
            combined: $output, stdout: $output, stderr: '', exitCode: 0,
        ));
        $this->app->instance(RMapi::class, new RMapi($user, $runner));
    }
}
