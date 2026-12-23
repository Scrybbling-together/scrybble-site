<?php

namespace Tests\OpenAPI;

use Spectator\Spectator;
use Tests\TestCase;

class SyncDeltaControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Spectator::using('openapi.yaml');
    }

    public function test_unauthenticated_response_matches_the_spec()
    {
        $this->getJson(route('sync.delta'))->assertValidResponse(401);
    }
}
