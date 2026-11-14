<?php

namespace Database\Factories;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => $this->nextCode(),
            'table_number' => fake()->numberBetween(1, 50),
            'transaction_date' => now('Asia/Jakarta')->toDateString(),
            'total_amount' => fake()->numberBetween(1, 100) * 1000,
            'payment_status' => Transaction::STATUS_BELUM_LUNAS,
            'created_by' => User::factory()->pegawai(),
        ];
    }

    /**
     * Set the transaction total amount.
     */
    public function withTotal(int $total): static
    {
        return $this->state(fn (array $attributes) => [
            'total_amount' => $total,
        ]);
    }

    /**
     * Generate the next transaction code from the PostgreSQL sequence.
     */
    private function nextCode(): string
    {
        return DB::selectOne(
            "SELECT 'TRX' || LPAD(nextval('transaction_code_seq')::text, 3, '0') AS code"
        )->code;
    }
}
