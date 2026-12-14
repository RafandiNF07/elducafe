<?php

namespace Database\Factories;

use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DetailTransaksi>
 */
class DetailTransaksiFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'idTransaksi' => Transaksi::factory(),
            'idMenu' => Menu::factory(),
            'hargaSatuan' => null,
            'jumlah' => fake()->numberBetween(1, 5),
            'subtotal' => null,
        ];
    }

    /**
     * Fill the snapshot columns from the related menu.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (DetailTransaksi $detail) {
            if ($detail->idMenu === null) {
                return;
            }

            $menu = Menu::withTrashed()->find($detail->idMenu);

            if ($menu === null) {
                return;
            }

            $detail->hargaSatuan ??= $menu->harga;
            $detail->subtotal ??= $detail->hitungSubtotal();
        });
    }

    /**
     * Use an existing menu and quantity for the item.
     */
    public function forMenu(Menu $menu, int $quantity = 1): static
    {
        return $this->state(fn (array $attributes) => [
            'idMenu' => $menu->idMenu,
            'hargaSatuan' => $menu->harga,
            'jumlah' => $quantity,
            'subtotal' => Money::mul($menu->harga, $quantity),
        ]);
    }
}
