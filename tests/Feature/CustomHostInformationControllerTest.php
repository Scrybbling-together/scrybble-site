<?php

namespace Tests\Feature;

use App\Enums\DeploymentEnvironment;
use Tests\TestCase;

class CustomHostInformationControllerTest extends TestCase
{
    public function test_self_host_setup_returns_404_when_not_self_hosted()
    {
        config(['scrybble.deployment_environment' => DeploymentEnvironment::Commercial->value]);

        $this->get(route('self-host-setup'))->assertNotFound();
    }
}
