<?php

namespace Tests\OpenAPI;

use App\Models\Sync;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spectator\Spectator;
use Tests\TestCase;

class SyncDeltaControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Spectator::using('openapi.yaml');
    }

    public function test_unauthenticated_response_matches_the_spec()
    {
        $this->getJson(route('sync.delta'))->assertValidResponse(401);
    }

    public function test_populated_response_matches_the_spec()
    {
        $user = User::factory()->create();
        Sync::factory()->downloadable()->for($user)->create();

        $this->actingAs($user, 'api')->getJson(route('sync.delta'))->assertValidResponse(200);
    }

    public function test_response_with_a_gone_sync_first_matches_the_spec()
    {
        $user = User::factory()->create();
        Sync::factory()->completed()->for($user)->create();
        Sync::factory()->downloadable()->for($user)->create();

        $this->actingAs($user, 'api')->getJson(route('sync.delta'))->assertValidResponse(200);
    }
}
