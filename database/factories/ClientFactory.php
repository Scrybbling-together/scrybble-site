<?php

namespace Database\Factories;

use Laravel\Passport\Database\Factories\ClientFactory as PassportClientFactory;

class ClientFactory extends PassportClientFactory
{
    public static function scrybbleDeviceFlow(): static
    {
        return static::new()->state(['name' => 'scrybble-device-flow']);
    }
}
