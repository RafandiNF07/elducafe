<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Services\Sistem;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class TransactionController extends Controller
{
    public function __construct(
        private readonly Sistem $sistem,
    ) {}

    /**
     * Display the transaction history (seluruh transaksi tersimpan).
     */
    public function index(Request $request): Response
    {
        return $this->renderHistory($request);
    }

    /**
     * Display a single stored transaction without changing any data.
     */
    public function show(Request $request, Transaksi $transaksi): Response
    {
        return $this->renderHistory(
            $request,
            $this->sistem->ambilDetailTransaksi($transaksi->idTransaksi),
        );
    }

    /**
     * Render the history list, optionally with one transaction opened as detail.
     */
    private function renderHistory(Request $request, ?Transaksi $selected = null): Response
    {
        try {
            $transactions = $this->sistem->ambilDaftarTransaksi()
                ->map(fn (Transaksi $transaksi) => $this->transactionListProps($transaksi));
        } catch (Throwable $exception) {
            report($exception);

            return Inertia::render('HalamanRiwayatTransaksi', [
                'transactions' => null,
                'selected' => $selected !== null ? $this->transactionDetailProps($selected) : null,
                'loadError' => 'Riwayat transaksi tidak dapat ditampilkan untuk sementara waktu…',
            ]);
        }

        return Inertia::render('HalamanRiwayatTransaksi', [
            'transactions' => $transactions,
            'selected' => $selected !== null ? $this->transactionDetailProps($selected) : null,
        ]);
    }

    /**
     * Map summary transaction fields for list rendering without loading item details.
     *
     * @return array<string, mixed>
     */
    private function transactionListProps(Transaksi $transaksi): array
    {
        return [
            'idTransaksi' => $transaksi->idTransaksi,
            'id' => $transaksi->idTransaksi,
            'idAkun' => $transaksi->idAkun,
            'tanggal' => $transaksi->tanggal?->toISOString(),
            'noMeja' => $transaksi->noMeja,
            'totalHarga' => $transaksi->totalHarga,
            'statusPembayaran' => $transaksi->statusPembayaran,
            'code' => $transaksi->idTransaksi,
            'table_number' => $transaksi->noMeja,
            'transaction_date' => $transaksi->tanggal?->toDateString(),
            'total_amount' => $transaksi->totalHarga,
            'payment_status' => $transaksi->statusPembayaran,
            'created_at' => $transaksi->tanggal?->toISOString(),
            'creator' => $transaksi->akun?->username,
        ];
    }

    /**
     * Map full transaction model including line items for the detail panel.
     *
     * @return array<string, mixed>
     */
    private function transactionDetailProps(Transaksi $transaksi): array
    {
        return [
            ...$this->transactionListProps($transaksi),
            'detailTransaksi' => $transaksi->detailTransaksi->map(fn ($detail) => [
                'idDetail' => $detail->idDetail,
                'id' => $detail->idDetail,
                'idTransaksi' => $detail->idTransaksi,
                'idMenu' => $detail->idMenu,
                'hargaSatuan' => $detail->hargaSatuan,
                'jumlah' => $detail->jumlah,
                'subtotal' => $detail->subtotal,
                'menu_name' => $detail->menu?->nama,
                'nama' => $detail->menu?->nama,
                'unit_price' => $detail->hargaSatuan,
                'quantity' => $detail->jumlah,
            ])->all(),
            'items' => $transaksi->detailTransaksi->map(fn ($detail) => [
                'id' => $detail->idDetail,
                'menu_name' => $detail->menu?->nama,
                'unit_price' => $detail->hargaSatuan,
                'quantity' => $detail->jumlah,
                'subtotal' => $detail->subtotal,
            ])->all(),
        ];
    }
}
