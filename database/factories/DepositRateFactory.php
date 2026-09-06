<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\DepositRate>
 */
class DepositRateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'amount' => fake()->randomFloat(2, 1000, 3000),
            'effective_from' => now(),
            'effective_to' => null,
            'created_at' => now(),
        ];
    }
}
