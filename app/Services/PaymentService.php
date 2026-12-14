<?php

namespace App\Services;

use App\Models\Transaksi;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * Change the payment status of a stored transaction.
     *
     * Struktur database tidak menyediakan tabel riwayat perubahan status,
     * sehingga hanya kolom statusPembayaran pada tabel transaksi yang
     * diperbarui. Parameter reason dan changedBy dipertahankan di lapisan
     * request/controller sebagai bagian dari kontrak aplikasi lama, tetapi
     * tidak disimpan ke tabel terpisah.
     */
    public function updateStatus(Transaksi $transaksi, string $status, ?string $reason = null, ?int $changedBy = null): Transaksi
    {
        $this->assertValidStatus($status);

        return DB::transaction(function () use ($transaksi, $status): Transaksi {
            $locked = Transaksi::query()
                ->lockForUpdate()
                ->find($transaksi->getKey());

            if ($locked === null) {
                throw new ModelNotFoundException('Transaksi tidak ditemukan.');
            }

            return $this->applyStatusChange($locked, $status);
        });
    }

    /**
     * Apply a status change to a transaction that is already inside a DB transaction.
     *
     * Used by OrderService when a customer pays immediately after ordering, so
     * the order and its details are committed or rolled back together.
     */
    public function applyStatusChange(Transaksi $transaksi, string $status, ?string $reason = null, ?int $changedBy = null): Transaksi
    {
        $this->assertValidStatus($status);

        if ($transaksi->statusPembayaran === $status) {
            throw ValidationException::withMessages([
                'statusPembayaran' => "Status pembayaran sudah {$status}.",
            ]);
        }

        $transaksi->perbaruiStatusPembayaran($status);

        return $transaksi->fresh(['detailTransaksi']);
    }

    private function assertValidStatus(string $status): void
    {
        if (! in_array($status, [Transaksi::STATUS_BELUM_LUNAS, Transaksi::STATUS_LUNAS], true)) {
            throw ValidationException::withMessages([
                'statusPembayaran' => 'Status pembayaran tidak valid.',
            ]);
        }
    }
}
