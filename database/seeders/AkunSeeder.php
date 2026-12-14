<?php

namespace Database\Seeders;

use App\Models\Akun;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AkunSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Akun::updateOrCreate(
            ['username' => 'owner'],
            [
                'password' => Hash::make(env('SEED_OWNER_PASSWORD') ?: 'Owner#Eldu2026!'),
                'peran' => Akun::PERAN_OWNER,
            ],
        );

        Akun::updateOrCreate(
            ['username' => 'pegawai'],
            [
                'password' => Hash::make(env('SEED_EMPLOYEE_PASSWORD') ?: 'Pegawai#Eldu2026!'),
                'peran' => Akun::PERAN_PEGAWAI,
            ],
        );
    }
}
