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
        Schema::create('transaksi', function (Blueprint $table) {
            $table->string('idTransaksi', 10)->primary();
            $table->integer('idAkun');
            $table->foreign('idAkun')->references('idAkun')->on('akun')->restrictOnDelete();
            $table->timestamp('tanggal')->useCurrent();
            $table->integer('noMeja');
            $table->decimal('totalHarga', 12, 2)->default(0.00);
            $table->string('statusPembayaran', 15)->default('Belum Lunas');

            $table->index('idAkun', 'transaksi_id_akun_idx');
        });

        DB::statement('ALTER TABLE transaksi ADD CONSTRAINT transaksi_no_meja_positive CHECK ("noMeja" > 0)');
        DB::statement("ALTER TABLE transaksi ADD CONSTRAINT transaksi_status_pembayaran_check CHECK (\"statusPembayaran\" IN ('Belum Lunas', 'Lunas'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};
