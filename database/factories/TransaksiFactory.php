<?php

namespace Database\Factories;

use App\Models\Akun;
use App\Models\Transaksi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaksi>
 */
class TransaksiFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tanggal' => now('Asia/Jakarta'),
            'noMeja' => fake()->numberBetween(1, 50),
            'totalHarga' => fake()->numberBetween(1, 100) * 1000,
            'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
            'idAkun' => Akun::factory()->pegawai(),
        ];
    }

    /**
     * Set the transaction total amount.
     */
    public function withTotal(int $total): static
    {
        return $this->state(fn (array $attributes) => [
            'totalHarga' => $total,
        ]);
    }
}
