<?php

declare(strict_types=1);

namespace Tests\Support;

trait ConfiguresEnvironment
{
    private function environment(): EnvironmentConfigurationFixture
    {
        return new EnvironmentConfigurationFixture($this->app['config']);
    }
}
