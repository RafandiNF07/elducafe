<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('akun', function (Blueprint $table) {
            $table->increments('idAkun');
            $table->string('username', 50)->unique();
            $table->string('password', 255);
            $table->string('peran', 20);
        });

        DB::statement('ALTER TABLE akun ADD CONSTRAINT akun_peran_check CHECK ("peran" IN (\'Owner\', \'Pegawai\'))');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('akun');
    }
};
