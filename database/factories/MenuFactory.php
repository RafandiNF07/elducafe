<?php

namespace Database\Factories;

use App\Models\DetailTransaksi;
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
            'nama' => fake()->unique()->words(2, true),
            'harga' => fake()->numberBetween(1, 100) * 1000,
            'kategori' => fake()->randomElement([
                Menu::KATEGORI_MAKANAN,
                Menu::KATEGORI_MINUMAN,
            ]),
        ];
    }

    /**
     * Attach a menu to existing transactions (used to exercise the delete guard).
     */
    public function usedInTransactions(int $count = 1): static
    {
        return $this->afterCreating(function (Menu $menu) use ($count) {
            DetailTransaksi::factory()
                ->count($count)
                ->forMenu($menu, fake()->numberBetween(1, 3))
                ->create();
        });
    }
}
