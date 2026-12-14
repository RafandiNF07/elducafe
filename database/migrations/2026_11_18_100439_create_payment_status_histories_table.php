<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabel payment_status_histories tidak ada pada desain struktur database,
     * sehingga migrasi ini sengaja tidak melakukan apa pun.
     */
    public function up(): void
    {
        //
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
