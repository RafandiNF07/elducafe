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
        Schema::create('payment_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->restrictOnDelete();
            $table->string('from_status', 20);
            $table->string('to_status', 20);
            $table->string('reason', 255);
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['transaction_id', 'created_at'], 'payment_status_histories_transaction_created_idx');
        });

        DB::statement("ALTER TABLE payment_status_histories ADD CONSTRAINT payment_status_histories_from_status_check CHECK (from_status IN ('Belum Lunas', 'Lunas'))");
        DB::statement("ALTER TABLE payment_status_histories ADD CONSTRAINT payment_status_histories_to_status_check CHECK (to_status IN ('Belum Lunas', 'Lunas'))");
        DB::statement('ALTER TABLE payment_status_histories ADD CONSTRAINT payment_status_histories_status_differs_check CHECK (from_status <> to_status)');
        DB::statement('ALTER TABLE payment_status_histories ADD CONSTRAINT payment_status_histories_reason_length_check CHECK (char_length(reason) BETWEEN 5 AND 255)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_status_histories');
    }
};
