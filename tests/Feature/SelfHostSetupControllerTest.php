<?php

namespace Tests\Feature;

use App\Enums\DeploymentEnvironment;
use Database\Factories\ClientFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SelfHostSetupControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_self_host_setup_returns_404_when_not_self_hosted()
    {
        config(['scrybble.deployment_environment' => DeploymentEnvironment::Commercial->value]);

        $this->get(route('self-host-setup'))->assertNotFound();
    }

    public function test_self_host_setup_shows_the_client_id()
    {
        config(['scrybble.deployment_environment' => DeploymentEnvironment::SelfHosted->value]);

        $client = ClientFactory::scrybbleDeviceFlow()->create();

        $this->get(route('self-host-setup'))
            ->assertOk()
            ->assertViewIs('selfHostInformation')
            ->assertSee($client->id);
    }

    public function test_self_host_setup_tells_you_to_initialize_when_no_client_exists()
    {
        config(['scrybble.deployment_environment' => DeploymentEnvironment::SelfHosted->value]);

        $this->get(route('self-host-setup'))
            ->assertOk()
            ->assertViewIs('selfHostInformation')
            ->assertSee('not been initialized')
            ->assertSee('TODO: Link to how-to documentation');
    }
}
