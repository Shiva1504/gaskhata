<?php

namespace Database\Factories;

use App\Enums\StockMovementType;
use App\Enums\StockVariant;
use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\StockMovement>
 */
class StockMovementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'item_id' => Item::factory(),
            'type' => StockMovementType::StockIn->value,
            'status_affected' => StockVariant::Available->value,
            'qty' => fake()->numberBetween(1, 20),
            'created_at' => now(),
        ];
    }
}
