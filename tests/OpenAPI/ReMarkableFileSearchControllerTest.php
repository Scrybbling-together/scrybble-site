<?php

namespace Tests\OpenAPI;

use App\Models\Sync;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spectator\Spectator;
use Tests\Support\FakesRMapiOutput;
use Tests\TestCase;

class ReMarkableFileSearchControllerTest extends TestCase
{
    use FakesRMapiOutput, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Spectator::using('openapi.yaml');
    }

    public function test_unauthenticated_response_matches_the_spec()
    {
        $this->postJson(route('remarkable.file-search'), ['starred' => true])->assertValidResponse(401);
    }

    public function test_search_response_matches_the_spec()
    {
        $user = User::factory()
            ->has(Sync::factory()->completed()->state(['filename' => '/Plan']))
            ->create();

        $this->fakeRMapiOutput($user, json_encode([
            [
                'id' => '4add466a-5307-4c68-ba10-92e0a4079772',
                'name' => 'Plan',
                'type' => 'DocumentType',
                'version' => 2,
                'modifiedClient' => '2024-10-11T16:48:08Z',
                'currentPage' => 9,
                'starred' => true,
                'parent' => '',
                'tags' => ['Work'],
            ],
        ]));

        $this->actingAs($user, 'api')
            ->postJson(route('remarkable.file-search'), ['starred' => true])
            ->assertValidResponse(200);
    }

    public function test_search_without_filters_response_matches_the_spec()
    {
        $this->actingAs(User::factory()->create(), 'api')
            ->postJson(route('remarkable.file-search'), [])
            ->assertValidResponse(422);
    }
}
