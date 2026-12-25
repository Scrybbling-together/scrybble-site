<?php

namespace Tests\OpenAPI;

use App\Models\Sync;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spectator\Spectator;
use Tests\TestCase;

class ReMarkableDocumentFeedbackShareControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Spectator::using('openapi.yaml');
    }

    public function test_unauthenticated_response_matches_the_spec()
    {
        $this->postJson(route('remarkable.document-feedback.share'))->assertValidResponse(401);
    }

    public function test_share_response_matches_the_spec()
    {
        $user = User::factory()->create();
        $sync = Sync::factory()->completed()->for($user)->create();

        $this->actingAs($user, 'api')
            ->postJson(route('remarkable.document-feedback.share'), [
                'sync_id' => $sync->id,
                'developer_access_consent_granted' => true,
                'open_access_consent_granted' => false,
            ])
            ->assertValidResponse(201);
    }

    public function test_invalid_share_response_matches_the_spec()
    {
        $this->actingAs(User::factory()->create(), 'api')
            ->postJson(route('remarkable.document-feedback.share'), [])
            ->assertValidResponse(422);
    }
}
