<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class TransactionController extends Controller
{
    /**
     * Display the transaction history.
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
            $transaksi->load(['detailTransaksi.menu', 'akun']),
        );
    }

    /**
     * Render the history list, optionally with one transaction opened as detail.
     */
    private function renderHistory(Request $request, ?Transaksi $selected = null): Response
    {
        $filterDate = $this->filterDate($request);

        try {
            $transactions = Transaksi::query()
                ->with(['detailTransaksi.menu', 'akun'])
                ->when($filterDate !== null, fn ($query) => $query->onDate($filterDate))
                ->orderByDesc('tanggal')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Transaksi $transaksi) => $this->transactionProps($transaksi));
        } catch (Throwable $exception) {
            report($exception);

            return Inertia::render('Transactions', [
                'transactions' => null,
                'filterDate' => $filterDate,
                'selected' => $selected !== null ? $this->transactionProps($selected) : null,
                'loadError' => 'Riwayat transaksi tidak dapat ditampilkan untuk sementara waktu…',
            ]);
        }

        return Inertia::render('Transactions', [
            'transactions' => $transactions,
            'filterDate' => $filterDate,
            'selected' => $selected !== null ? $this->transactionProps($selected) : null,
        ]);
    }

    /**
     * Return a valid Y-m-d filter date or null when the query value is absent/invalid.
     */
    private function filterDate(Request $request): ?string
    {
        $raw = $request->query('date');

        if (! is_string($raw) || $raw === '') {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $raw);
        } catch (Throwable) {
            return null;
        }

        return $parsed->format('Y-m-d') === $raw ? $raw : null;
    }

    /**
     * Map transaction model to props for Inertia.
     *
     * @return array<string, mixed>
     */
    private function transactionProps(Transaksi $transaksi): array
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
