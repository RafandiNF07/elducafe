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
        Schema::create('menu', function (Blueprint $table) {
            $table->increments('idMenu');
            $table->string('nama', 100);
            $table->decimal('harga', 10, 2);
            $table->string('kategori', 50);
            $table->timestamp('deletedAt')->nullable();
        });

        DB::statement('ALTER TABLE menu ADD CONSTRAINT menu_harga_positive CHECK (harga > 0)');
        DB::statement("ALTER TABLE menu ADD CONSTRAINT menu_kategori_check CHECK (kategori IN ('Makanan', 'Minuman'))");
        DB::statement('CREATE UNIQUE INDEX menu_nama_unique_active ON menu (nama) WHERE "deletedAt" IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menu');
    }
};
