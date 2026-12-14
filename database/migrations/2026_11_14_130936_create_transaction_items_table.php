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
        Schema::create('detailtransaksi', function (Blueprint $table) {
            $table->increments('idDetail');
            $table->string('idTransaksi', 10);
            $table->integer('idMenu');
            $table->decimal('hargaSatuan', 10, 2);
            $table->integer('jumlah');
            $table->decimal('subtotal', 12, 2);

            $table->foreign('idTransaksi')->references('idTransaksi')->on('transaksi')->cascadeOnDelete();
            $table->foreign('idMenu')->references('idMenu')->on('menu')->restrictOnDelete();

            $table->index('idTransaksi', 'detailtransaksi_id_transaksi_idx');
            $table->index('idMenu', 'detailtransaksi_id_menu_idx');
        });

        DB::statement('ALTER TABLE detailtransaksi ADD CONSTRAINT detailtransaksi_harga_satuan_positive CHECK ("hargaSatuan" > 0)');
        DB::statement('ALTER TABLE detailtransaksi ADD CONSTRAINT detailtransaksi_jumlah_positive CHECK ("jumlah" > 0)');
        DB::statement('ALTER TABLE detailtransaksi ADD CONSTRAINT detailtransaksi_subtotal_match CHECK ("subtotal" = "hargaSatuan" * "jumlah")');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detailtransaksi');
    }
};
