<?php

namespace Tests\OpenAPI;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spectator\Spectator;
use Tests\TestCase;

class ResetReMarkableConnectionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Spectator::using('openapi.yaml');
    }

    public function test_unauthenticated_response_matches_the_spec()
    {
        $this->deleteJson(route('remarkable.disconnect'))->assertValidResponse(401);
    }

    public function test_reset_response_matches_the_spec()
    {
        $this->actingAs(User::factory()->create(), 'api')
            ->deleteJson(route('remarkable.disconnect'))
            ->assertValidResponse(200);
    }
}
