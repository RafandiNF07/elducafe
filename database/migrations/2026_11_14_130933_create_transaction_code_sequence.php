<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Sequence tidak dimiliki tabel mana pun, jadi migrate:fresh tidak
        // menghapusnya. Drop lebih dulu agar fresh migration selalu mulai dari 1.
        DB::statement('DROP SEQUENCE IF EXISTS transaction_code_seq');
        DB::statement('CREATE SEQUENCE transaction_code_seq START 1');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP SEQUENCE IF EXISTS transaction_code_seq');
    }
};
