<?php

namespace App\Services;

use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderService
{
    /**
     * Create a new transaction from the given order payload.
     *
     * Seluruh perhitungan dilakukan di server memakai harga dari basis data.
     * Sesuai use case specification UC-03, transaksi baru selalu berstatus
     * Belum Lunas.
     *
     * @param  array<int, array{menu_id: int, quantity: int}>  $items
     */
    public function createOrder(int $tableNumber, array $items, int $createdBy): Transaksi
    {
        return DB::transaction(function () use ($tableNumber, $items, $createdBy): Transaksi {
            $menuIds = collect($items)->pluck('menu_id')->all();

            $menus = Menu::query()
                ->whereIn('idMenu', $menuIds)
                ->get()
                ->keyBy('idMenu');

            $details = [];
            $totalCents = 0;

            foreach ($items as $item) {
                $menu = $menus->get($item['menu_id']);

                if ($menu === null) {
                    throw new RuntimeException('Menu tidak ditemukan.');
                }

                $jumlah = (int) $item['quantity'];
                $hargaSatuan = (string) $menu->harga;
                $subtotal = Money::mul($hargaSatuan, $jumlah);

                $details[] = [
                    'idMenu' => $menu->idMenu,
                    'hargaSatuan' => $hargaSatuan,
                    'jumlah' => $jumlah,
                    'subtotal' => $subtotal,
                ];

                $totalCents += Money::toCents($subtotal);
            }

            $transaksi = Transaksi::create([
                'tanggal' => now('Asia/Jakarta'),
                'noMeja' => $tableNumber,
                'totalHarga' => Money::fromCents($totalCents),
                'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
                'idAkun' => $createdBy,
            ]);

            foreach ($details as $detail) {
                DetailTransaksi::create(array_merge($detail, [
                    'idTransaksi' => $transaksi->idTransaksi,
                ]));
            }

            return $transaksi->load('detailTransaksi');
        });
    }

    /**
     * Update the table number of an existing transaction.
     *
     * Only the table number is changed; items, prices, and total remain untouched.
     */
    public function updateTableNumber(Transaksi $transaction, int $tableNumber): Transaksi
    {
        Transaksi::ubahNomorMeja($transaction->idTransaksi, $tableNumber);

        return $transaction->fresh();
    }
}
