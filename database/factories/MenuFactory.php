<?php

namespace Database\Factories;

use App\Models\Menu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Menu>
 */
class MenuFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'price' => fake()->numberBetween(1, 100) * 1000,
            'category' => fake()->randomElement([
                Menu::CATEGORY_MAKANAN,
                Menu::CATEGORY_MINUMAN,
            ]),
        ];
    }
}
