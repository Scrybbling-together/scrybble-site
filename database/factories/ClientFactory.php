<?php

namespace Database\Factories;

use App\Enums\OAuthClientName;
use Laravel\Passport\Database\Factories\ClientFactory as PassportClientFactory;

class ClientFactory extends PassportClientFactory
{
    public static function scrybbleDeviceFlow(): static
    {
        return static::new()->state(['name' => OAuthClientName::ScrybbleDeviceFlow->value]);
    }
}
