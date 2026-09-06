<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\CylinderPrice>
 */
class CylinderPriceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'price' => fake()->randomFloat(2, 800, 2000),
            'effective_from' => now(),
            'effective_to' => null,
            'created_at' => now(),
        ];
    }
}
