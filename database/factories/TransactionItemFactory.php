<?php

namespace Database\Factories;

use App\Models\Menu;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransactionItem>
 */
class TransactionItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'transaction_id' => Transaction::factory(),
            'menu_id' => Menu::factory(),
            'menu_name' => null,
            'unit_price' => null,
            'quantity' => fake()->numberBetween(1, 5),
            'subtotal' => null,
        ];
    }

    /**
     * Fill the snapshot columns from the related menu.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (TransactionItem $item) {
            if ($item->menu_id === null) {
                return;
            }

            $menu = Menu::withTrashed()->find($item->menu_id);

            if ($menu === null) {
                return;
            }

            $item->menu_name ??= $menu->name;
            $item->unit_price ??= $menu->price;
            $item->subtotal ??= $item->unit_price * $item->quantity;
        });
    }

    /**
     * Use an existing menu and quantity for the item.
     */
    public function forMenu(Menu $menu, int $quantity = 1): static
    {
        return $this->state(fn (array $attributes) => [
            'menu_id' => $menu->id,
            'menu_name' => $menu->name,
            'unit_price' => $menu->price,
            'quantity' => $quantity,
            'subtotal' => $menu->price * $quantity,
        ]);
    }
}
