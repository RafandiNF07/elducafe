<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Kolom description dan image_path tidak ada pada desain tabel menu,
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
