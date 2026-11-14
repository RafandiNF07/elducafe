<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'owner'],
            [
                'name' => 'Owner EL DU Cafe',
                'password' => Hash::make(env('SEED_OWNER_PASSWORD') ?: 'Owner#Eldu2026!'),
                'role' => User::ROLE_OWNER,
            ],
        );

        User::updateOrCreate(
            ['username' => 'pegawai'],
            [
                'name' => 'Pegawai EL DU Cafe',
                'password' => Hash::make(env('SEED_EMPLOYEE_PASSWORD') ?: 'Pegawai#Eldu2026!'),
                'role' => User::ROLE_PEGAWAI,
            ],
        );
    }
}
