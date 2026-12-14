<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            "customer_id" => User::factory()->customer(),
            "address_line_1" => fake()->streetAddress(),
            "address_line_2" => fake()->secondaryAddress(),
            "address_line_3" => fake()->secondaryAddress(),
            "post_code" => fake()->postcode(),
            "city" => fake()->city()
        ];
    }
}
