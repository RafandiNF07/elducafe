<?php

namespace App\Http\Controllers;

use App\Exceptions\TransaksiTidakDitemukanException;
use App\Http\Requests\UpdatePaymentRequest;
use App\Models\Transaksi;
use App\Services\Sistem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(
        private readonly Sistem $sistem,
    ) {}

    /**
     * Display stored transactions together with their latest payment status.
     *
     * Bila parameter pencarian diisi, pencarian melewati Sistem::cariTransaksi()
     * → Transaksi::cariTransaksi() sesuai SD-22.
     */
    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->toString());

        if ($search === '') {
            return $this->renderPayments();
        }

        try {
            $transaksi = $this->sistem->cariTransaksi($search);

            return $this->renderPayments(
                selected: $this->sistem->ambilDetailTransaksi($transaksi->idTransaksi),
                search: $search,
            );
        } catch (TransaksiTidakDitemukanException $exception) {
            return $this->renderPayments(
                selected: null,
                search: $search,
                searchError: $exception->getMessage(),
            );
        }
    }

    /**
     * Display the selected transaction's details on demand (UC-04 sd 19–22).
     */
    public function show(string $idTransaksi): Response
    {
        $normalized = trim($idTransaksi);

        try {
            $transaksi = $this->sistem->cariTransaksi($normalized);
        } catch (TransaksiTidakDitemukanException $exception) {
            return $this->renderPayments(
                selected: null,
                search: $normalized,
                searchError: $exception->getMessage(),
            );
        }

        return $this->renderPayments(
            selected: $this->sistem->ambilDetailTransaksi($transaksi->idTransaksi),
        );
    }

    /**
     * Update the payment status of a stored transaction.
     */
    public function update(UpdatePaymentRequest $request, Transaksi $transaksi): RedirectResponse
    {
        $data = $request->validated();
        $status = (string) ($data['statusPembayaran'] ?? $data['payment_status'] ?? '');

        try {
            $this->sistem->ubahStatusPembayaran($transaksi->idTransaksi, $status);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('payments.index')
                ->withInput()
                ->withErrors(['statusPembayaran' => 'Status pembayaran tidak dapat diperbarui untuk sementara waktu…']);
        }

        return redirect()
            ->route('payments.index', status: 303)
            ->with('success', "Status {$transaksi->idTransaksi} berhasil diperbarui menjadi {$status}.");
    }

    /**
     * Render the payment list, optionally with one selected transaction's detail.
     */
    private function renderPayments(
        ?Transaksi $selected = null,
        string $search = '',
        ?string $searchError = null,
    ): Response {
        try {
            $transactions = $this->sistem->ambilDaftarTransaksi()
                ->map(fn (Transaksi $transaksi) => $this->transactionListProps($transaksi));
        } catch (Throwable $exception) {
            report($exception);

            return Inertia::render('HalamanStatusPembayaran', [
                'transactions' => [],
                'selected' => $selected !== null ? $this->transactionDetailProps($selected) : null,
                'search' => $search,
                'searchError' => $searchError,
                'loadError' => 'Daftar transaksi tidak dapat ditampilkan untuk sementara waktu…',
            ]);
        }

        return Inertia::render('HalamanStatusPembayaran', [
            'transactions' => $transactions,
            'selected' => $selected !== null ? $this->transactionDetailProps($selected) : null,
            'search' => $search,
            'searchError' => $searchError,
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
