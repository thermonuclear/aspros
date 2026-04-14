<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected array $categories = [
        'Engine',
        'Suspension',
        'Brakes',
        'Electrical',
        'Body',
    ];

    public function definition(): array
    {
        $category = fake()->randomElement($this->categories);

        return [
            'name' => fake()->words(2, true) . ' ' . $category,
            'sku' => strtoupper(fake()->bothify('???-#####')),
            'price' => fake()->randomFloat(2, 10, 5000),
            'stock_quantity' => fake()->numberBetween(0, 100),
            'category' => $category,
        ];
    }
}
