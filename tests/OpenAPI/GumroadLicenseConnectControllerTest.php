<?php

namespace Tests\OpenAPI;

use App\Models\GumroadLicense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spectator\Spectator;
use Tests\Support\FakesGumroadApi;
use Tests\TestCase;

class GumroadLicenseConnectControllerTest extends TestCase
{
    use FakesGumroadApi;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Spectator::using('openapi.yaml');
    }

    public function test_unauthenticated_response_matches_the_spec()
    {
        $this->postJson(route('gumroad.license.connect'))->assertValidResponse(401);
    }

    public function test_accepted_license_response_matches_the_spec()
    {
        $this->gumroadApiAccepts();

        $this->actingAs(User::factory()->create(), 'api')
            ->postJson(route('gumroad.license.connect'), ['license' => 'abc'])
            ->assertValidResponse(200);
    }

    public function test_invalid_request_response_matches_the_spec()
    {
        $this->actingAs(User::factory()->create(), 'api')
            ->postJson(route('gumroad.license.connect'), [])
            ->assertValidResponse(422);
    }

    public function test_already_connected_response_matches_the_spec()
    {
        $user = User::factory()->has(GumroadLicense::factory()->valid())->create();

        $this->actingAs($user, 'api')
            ->postJson(route('gumroad.license.connect'), ['license' => 'abc'])
            ->assertValidResponse(422);
    }

    public function test_unknown_license_response_matches_the_spec()
    {
        $this->gumroadApiDoesNotKnowTheLicense();

        $this->actingAs(User::factory()->create(), 'api')
            ->postJson(route('gumroad.license.connect'), ['license' => 'abc'])
            ->assertValidResponse(422);
    }

    public function test_gumroad_api_error_response_matches_the_spec()
    {
        $this->gumroadApiIsUnavailable();

        $this->actingAs(User::factory()->create(), 'api')
            ->postJson(route('gumroad.license.connect'), ['license' => 'abc'])
            ->assertValidResponse(503);
    }
}
