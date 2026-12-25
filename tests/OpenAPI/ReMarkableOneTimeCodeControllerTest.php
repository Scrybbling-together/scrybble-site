<?php

namespace Tests\OpenAPI;

use App\Models\User;
use App\Services\RMapi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Spectator\Spectator;
use Tests\Support\FakesRMapiOutput;
use Tests\TestCase;

class ReMarkableOneTimeCodeControllerTest extends TestCase
{
    use FakesRMapiOutput;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Spectator::using('openapi.yaml');
    }

    public function test_unauthenticated_response_matches_the_spec()
    {
        $this->postJson(route('remarkable.one-time-code'))->assertValidResponse(401);
    }

    public function test_accepted_code_response_matches_the_spec()
    {
        Event::fake();
        $user = User::factory()->create();
        $this->fakeRMapiOutput($user, RMapi::OUTPUT_REFRESHING);

        $this->actingAs($user, 'api')
            ->postJson(route('remarkable.one-time-code'), ['code' => 'abcdefgh'])
            ->assertValidResponse(200);
    }

    public function test_invalid_code_response_matches_the_spec()
    {
        $this->actingAs(User::factory()->create(), 'api')
            ->postJson(route('remarkable.one-time-code'), [])
            ->assertValidResponse(422);
    }

    public function test_rejected_code_response_matches_the_spec()
    {
        $user = User::factory()->create();
        $this->fakeRMapiOutput($user, RMapi::OUTPUT_INCORRECT_CODE);

        $this->actingAs($user, 'api')
            ->postJson(route('remarkable.one-time-code'), ['code' => 'abcdefgh'])
            ->assertValidResponse(422);
    }
}
