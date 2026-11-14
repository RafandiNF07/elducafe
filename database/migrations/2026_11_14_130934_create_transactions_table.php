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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->integer('table_number');
            $table->date('transaction_date');
            $table->bigInteger('total_amount');
            $table->string('payment_status', 20)->default('Belum Lunas');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->index(['transaction_date', 'payment_status'], 'transactions_date_status_idx');
            $table->index('created_by', 'transactions_created_by_idx');
        });

        DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_table_number_positive CHECK (table_number > 0)');
        DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_total_positive CHECK (total_amount > 0)');
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_payment_status_check CHECK (payment_status IN ('Belum Lunas', 'Lunas'))");
        DB::statement("ALTER TABLE transactions ALTER COLUMN transaction_date SET DEFAULT ((now() AT TIME ZONE 'Asia/Jakarta')::date)");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
