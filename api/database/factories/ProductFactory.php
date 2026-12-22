<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->word(),
            'sku' => fake()->unique()->regexify('[A-Z0-9]{8}'),
            'description' => fake()->paragraph(),
            'price' => fake()->numberBetween(100, 100000),
            'is_available' => fake()->boolean(90),
        ];
    }


    /**
     * Add category relationships.
     */
    public function withCategories(): static
    {
        return $this->afterCreating(function (Product $product) {
            $product->categories()->attach(
                \App\Models\Category::inRandomOrder()
                    ->take(fake()->numberBetween(1, 3))
                    ->pluck('id')
            );
        });
    }

    public function available()
    {
        return $this->state(fn (array $attributes) => [
            'is_available' => true,
        ]);
    }

    public function notAvailable()
    {
        return $this->state(fn (array $attributes) => [
            'is_available' => false,
        ]);
    }
}
