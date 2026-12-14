<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            "customer_id" => fn () => User::query()
                ->where('role', '=', UserRole::CUSTOMER)
                ->inRandomOrder()
                ->value('id')
                ?? User::factory()->customer()->create()->id,
            "address_id" => fn(array $attributes) => Address::query()
                ->where('customer_id', '=', $attributes['customer_id'])
                ->inRandomOrder()
                ->value('id')
                ?? Address::factory()->create([
                    'customer_id' => $attributes['customer_id'],
                ])->id,
            "comment" => fake()->paragraph(),
            "paid_at" => null,
            "shipped_at" => null,
            "canceled_at" => null,
        ];
    }

    private function hasBeenCanceled(array $attributes): bool
    {
        return $attributes['canceled_at'] !== null;
    }

    public function canceled()
    {
        return $this->state(function (array $attributes) {
            return [
                'canceled_at' => fake()->dateTimeBetween('-1 month', 'now'),
                'shipped_at' => null,
                'paid_at' => null,
            ];
        });
    }

    public function shipped()
    {
        return $this->paid()->state(function (array $attributes) {
            return [
                'shipped_at' => 
                    $this->hasBeenCanceled($attributes) 
                    ? null
                    : fake()->dateTimeBetween($attributes['paid_at'], 'now'),
            ];
        });
    }

    public function paid()
    {
        return $this->state(function (array $attributes) {
            return [
                'paid_at' => 
                    $this->hasBeenCanceled($attributes) 
                    ? null
                    : fake()->dateTimeBetween('-2 month', '-1 week'),
            ];
        });
    }
}
