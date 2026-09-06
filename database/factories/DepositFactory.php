<?php

namespace Database\Factories;

use App\Enums\DepositType;
use App\Models\Customer;
use App\Models\DepositRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Deposit>
 */
class DepositFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => Customer::factory(),
            'no_of_cylinders' => fake()->numberBetween(1, 4),
            'amount' => null,
            'deposit_rate_id' => fn () => DepositRate::current()->value('id')
                ?? DepositRate::factory()->create()->id,
            'type' => DepositType::Deposit->value,
        ];
    }

    public function refund(): static
    {
        return $this->state(fn () => ['type' => DepositType::Refund->value]);
    }
}
