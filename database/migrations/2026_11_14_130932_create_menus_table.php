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
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->integer('price');
            $table->string('category', 10);
            $table->softDeletesTz();
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE menus ADD CONSTRAINT menus_price_positive CHECK (price > 0)');
        DB::statement("ALTER TABLE menus ADD CONSTRAINT menus_category_check CHECK (category IN ('Makanan', 'Minuman'))");
        DB::statement('CREATE UNIQUE INDEX menus_name_unique_active ON menus (name) WHERE deleted_at IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
