<?php

namespace Database\Factories;

use App\Models\Menu;
use App\Models\TransactionItem;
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
            'description' => null,
            'image_path' => null,
        ];
    }

    /**
     * Attach a menu to existing transactions (used to exercise the delete guard).
     */
    public function usedInTransactions(int $count = 1): static
    {
        return $this->afterCreating(function (Menu $menu) use ($count) {
            TransactionItem::factory()
                ->count($count)
                ->forMenu($menu, fake()->numberBetween(1, 3))
                ->create();
        });
    }
}
