<?php

namespace Database\Factories;

use App\Models\DeliveryZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryZone>
 */
class DeliveryZoneFactory extends Factory
{
    protected $model = DeliveryZone::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->city(),
            'fee' => fake()->randomElement([1.50, 2.00, 2.50, 3.00]),
            'estimated_minutes' => fake()->numberBetween(10, 30),
            'is_active' => true,
        ];
    }
}
