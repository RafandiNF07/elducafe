<?php

namespace Database\Factories;

use App\Models\Akun;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Akun>
 */
class AkunFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => Str::lower(fake()->unique()->userName()),
            'password' => static::$password ??= Hash::make('password'),
            'peran' => Akun::PERAN_PEGAWAI,
        ];
    }

    /**
     * Indicate that the user is an owner.
     */
    public function owner(): static
    {
        return $this->state(fn (array $attributes) => [
            'peran' => Akun::PERAN_OWNER,
        ]);
    }

    /**
     * Indicate that the user is an employee.
     */
    public function pegawai(): static
    {
        return $this->state(fn (array $attributes) => [
            'peran' => Akun::PERAN_PEGAWAI,
        ]);
    }
}
