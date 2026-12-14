<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Kolom category dan name tidak ada pada desain tabel menu (nama dan
     * kategori memakai indeks tersendiri), sehingga migrasi ini sengaja tidak
     * melakukan apa pun.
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
