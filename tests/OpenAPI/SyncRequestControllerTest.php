<?php

namespace Tests\OpenAPI;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Spectator\Spectator;
use Tests\TestCase;

class SyncRequestControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Spectator::using('openapi.yaml');
        Queue::fake();
    }

    public function test_unauthenticated_response_matches_the_spec()
    {
        $this->postJson(route('sync.request'))->assertValidResponse(401);
    }

    public function test_queued_sync_response_matches_the_spec()
    {
        $this->actingAs(User::factory()->create(), 'api')
            ->postJson(route('sync.request'), ['rmFileId' => 'abc123', 'name' => '/sketches/drawing.pdf'])
            ->assertValidResponse(200);
    }

    public function test_invalid_request_response_matches_the_spec()
    {
        $this->actingAs(User::factory()->create(), 'api')
            ->postJson(route('sync.request'), [])
            ->assertValidResponse(422);
    }
}
