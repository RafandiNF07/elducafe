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
        Schema::create('transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->foreignId('menu_id')->constrained('menus')->restrictOnDelete();
            $table->string('menu_name', 100);
            $table->integer('unit_price');
            $table->integer('quantity');
            $table->bigInteger('subtotal');

            $table->unique(['transaction_id', 'menu_id'], 'transaction_items_transaction_menu_unique');
            $table->index('transaction_id', 'transaction_items_transaction_id_idx');
            $table->index('menu_id', 'transaction_items_menu_id_idx');
        });

        DB::statement('ALTER TABLE transaction_items ADD CONSTRAINT transaction_items_unit_price_positive CHECK (unit_price > 0)');
        DB::statement('ALTER TABLE transaction_items ADD CONSTRAINT transaction_items_quantity_positive CHECK (quantity > 0)');
        DB::statement('ALTER TABLE transaction_items ADD CONSTRAINT transaction_items_subtotal_match CHECK (subtotal = unit_price * quantity)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaction_items');
    }
};
