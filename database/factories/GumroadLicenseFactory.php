<?php

namespace Database\Factories;

use App\Models\GumroadLicense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GumroadLicense>
 */
class GumroadLicenseFactory extends Factory
{
    protected $model = GumroadLicense::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'license' => $this->faker->uuid(),
            'valid' => false,
        ];
    }

    public function valid(): static
    {
        return $this->state(fn (array $attributes) => ['valid' => true]);
    }
}
