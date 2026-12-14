<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePaymentRequest;
use App\Models\Transaksi;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    /**
     * Display stored transactions together with their latest payment status.
     */
    public function index(): Response
    {
        try {
            $transactions = Transaksi::query()
                ->with(['detailTransaksi.menu', 'akun'])
                ->latest('tanggal')
                ->limit(100)
                ->get()
                ->map(fn (Transaksi $transaksi) => $this->transactionProps($transaksi));
        } catch (Throwable $exception) {
            report($exception);

            return Inertia::render('Payments', [
                'transactions' => [],
                'loadError' => 'Daftar transaksi tidak dapat ditampilkan untuk sementara waktu…',
            ]);
        }

        return Inertia::render('Payments', [
            'transactions' => $transactions,
        ]);
    }

    /**
     * Update the payment status of a stored transaction.
     */
    public function update(UpdatePaymentRequest $request, Transaksi $transaksi): RedirectResponse
    {
        $data = $request->validated();
        $status = (string) ($data['statusPembayaran'] ?? $data['payment_status'] ?? '');

        try {
            $this->paymentService->updateStatus(
                transaksi: $transaksi,
                status: $status,
                reason: isset($data['reason']) ? (string) $data['reason'] : null,
                changedBy: (int) $request->user()->getKey(),
            );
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
            'histories' => [],
        ];
    }
}
