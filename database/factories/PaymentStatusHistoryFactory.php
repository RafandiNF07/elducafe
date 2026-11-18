<?php

namespace Database\Factories;

use App\Models\PaymentStatusHistory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentStatusHistory>
 */
class PaymentStatusHistoryFactory extends Factory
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
            'from_status' => Transaction::STATUS_BELUM_LUNAS,
            'to_status' => Transaction::STATUS_LUNAS,
            'reason' => fake()->sentence(),
            'changed_by' => User::factory()->pegawai(),
        ];
    }
}
