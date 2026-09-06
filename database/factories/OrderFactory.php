<?php

namespace Database\Factories;

use App\Enums\OrderExchangeType;
use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => Customer::factory(),
            'item_id' => fn () => Item::defaultCylinder()?->id ?? Item::factory()->cylinder()->create()->id,
            'qty' => fake()->numberBetween(1, 5),
            'exchange_type' => OrderExchangeType::EmptyReceived->value,
            'amount' => null,
            'cylinder_price_id' => null,
            'order_date' => now()->toDateString(),
            'status' => OrderStatus::Pending->value,
        ];
    }

    public function delivered(): static
    {
        return $this->state(fn () => ['status' => OrderStatus::Delivered->value]);
    }

    public function forItem(Item $item): static
    {
        return $this->state(fn () => [
            'item_id' => $item->id,
            'exchange_type' => $item->tracks_full_empty ? OrderExchangeType::EmptyReceived->value : null,
        ]);
    }

    public function newConnection(): static
    {
        return $this->state(fn () => ['exchange_type' => OrderExchangeType::NewConnection->value]);
    }
}
