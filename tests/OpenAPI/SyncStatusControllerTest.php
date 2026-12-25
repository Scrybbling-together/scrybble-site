<?php

namespace Tests\OpenAPI;

use App\Models\Sync;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spectator\Spectator;
use Tests\TestCase;

class SyncStatusControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Spectator::using('openapi.yaml');
    }

    public function test_unauthenticated_response_matches_the_spec()
    {
        $this->postJson(route('sync.status'))->assertValidResponse(401);
    }

    public function test_running_sync_response_matches_the_spec()
    {
        $user = User::factory()->create();
        $sync = Sync::factory()->for($user)->create();

        $this->actingAs($user, 'api')
            ->postJson(route('sync.status'), ['sync_id' => $sync->id])
            ->assertValidResponse(200);
    }

    public function test_completed_sync_response_matches_the_spec()
    {
        $user = User::factory()->create();
        $sync = Sync::factory()->downloadable()->for($user)->create();

        $this->actingAs($user, 'api')
            ->postJson(route('sync.status'), ['sync_id' => $sync->id])
            ->assertValidResponse(200);
    }

    public function test_gone_sync_response_matches_the_spec()
    {
        $user = User::factory()->create();
        // completed() but not downloadable()
        $sync = Sync::factory()->completed()->for($user)->create();

        $this->actingAs($user, 'api')
            ->postJson(route('sync.status'), ['sync_id' => $sync->id])
            ->assertValidResponse(410);
    }
}
