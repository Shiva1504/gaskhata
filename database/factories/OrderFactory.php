<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\CylinderPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $qty = fake()->numberBetween(1, 5);

        return [
            'user_id' => Customer::factory(),
            'qty' => $qty,
            'amount' => null,
            'cylinder_price_id' => fn () => CylinderPrice::current()->value('id')
                ?? CylinderPrice::factory()->create()->id,
            'order_date' => now()->toDateString(),
            'status' => OrderStatus::Pending->value,
        ];
    }

    public function delivered(): static
    {
        return $this->state(fn () => ['status' => OrderStatus::Delivered->value]);
    }
}
