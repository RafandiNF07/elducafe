<?php

namespace App\Services;

use App\Models\Transaksi;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * Ubah status pembayaran transaksi tersimpan menjadi Lunas.
     *
     * Sesuai use case specification UC-04, status hanya dapat berubah dari
     * Belum Lunas menjadi Lunas setelah pembayaran diterima dan dikonfirmasi.
     */
    public function updateStatus(Transaksi $transaksi, string $status): Transaksi
    {
        $this->assertValidStatus($status);

        return DB::transaction(function () use ($transaksi, $status): Transaksi {
            $locked = Transaksi::query()
                ->lockForUpdate()
                ->find($transaksi->getKey());

            if ($locked === null) {
                throw new ModelNotFoundException('Transaksi tidak ditemukan.');
            }

            if ($locked->statusPembayaran === $status) {
                throw ValidationException::withMessages([
                    'statusPembayaran' => "Status pembayaran sudah {$status}.",
                ]);
            }

            if ($locked->statusPembayaran !== Transaksi::STATUS_BELUM_LUNAS) {
                throw ValidationException::withMessages([
                    'statusPembayaran' => 'Status pembayaran hanya dapat diubah dari Belum Lunas menjadi Lunas.',
                ]);
            }

            Transaksi::perbaruiStatusPembayaran($locked->idTransaksi, $status);

            return $locked->fresh(['detailTransaksi']);
        });
    }

    private function assertValidStatus(string $status): void
    {
        if ($status !== Transaksi::STATUS_LUNAS) {
            throw ValidationException::withMessages([
                'statusPembayaran' => 'Status pembayaran hanya dapat diubah menjadi Lunas.',
            ]);
        }
    }
}
