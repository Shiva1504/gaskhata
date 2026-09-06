<?php

namespace Database\Factories;

use App\Enums\ItemCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Item>
 */
class ItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'category' => ItemCategory::Accessory->value,
            'unit' => 'piece',
            'price' => fake()->randomFloat(2, 100, 800),
            'tracks_full_empty' => false,
            'status' => 'active',
        ];
    }

    public function cylinder(): static
    {
        return $this->state(fn () => [
            'name' => '14.2kg Cylinder',
            'category' => ItemCategory::Cylinder->value,
            'price' => null,
            'tracks_full_empty' => true,
        ]);
    }
}
