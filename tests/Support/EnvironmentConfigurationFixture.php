<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Enums\DeploymentEnvironment;
use Illuminate\Contracts\Config\Repository;

/**
 * Arranges the deployment's configuration for a test, without the config keys and values.
 */
final class EnvironmentConfigurationFixture
{
    public function __construct(private readonly Repository $config) {}

    public function selfHosted(): self
    {
        $this->config->set('scrybble.deployment_environment', DeploymentEnvironment::SelfHosted->value);

        return $this;
    }

    public function commercial(): self
    {
        $this->config->set('scrybble.deployment_environment', DeploymentEnvironment::Commercial->value);

        return $this;
    }
}
