<?php

namespace App\Http\Controllers;

use App\Exceptions\RekapDataException;
use App\Exceptions\RekapPerhitunganException;
use App\Models\Transaksi;
use App\Services\Sistem;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ReportController extends Controller
{
    public function __construct(
        private readonly Sistem $sistem,
    ) {}

    /**
     * Display today's revenue summary (Owner only).
     */
    public function daily(): Response
    {
        $date = now('Asia/Jakarta')->toDateString();

        try {
            $rekap = $this->sistem->ambilRekapPendapatan($date);
        } catch (RekapDataException $exception) {
            report($exception);

            return Inertia::render('HalamanRekapPendapatan', [
                'summary' => null,
                'transactions' => [],
                'loadError' => 'Rekapitulasi pendapatan gagal diambil. Silakan coba lagi.',
            ]);
        } catch (RekapPerhitunganException|Throwable $exception) {
            report($exception);

            return Inertia::render('HalamanRekapPendapatan', [
                'summary' => null,
                'transactions' => [],
                'loadError' => 'Perhitungan rekapitulasi gagal dilakukan. Silakan coba lagi.',
            ]);
        }

        $transactions = collect($rekap['transactions'] ?? [])
            ->map(fn (Transaksi $transaksi) => [
                'idTransaksi' => $transaksi->idTransaksi,
                'noMeja' => $transaksi->noMeja,
                'totalHarga' => $transaksi->totalHarga,
                'statusPembayaran' => $transaksi->statusPembayaran,
            ])
            ->values()
            ->all();

        unset($rekap['transactions']);

        return Inertia::render('HalamanRekapPendapatan', [
            'summary' => $rekap,
            'transactions' => $transactions,
        ]);
    }
}
