<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    /**
     * Display today's revenue summary (Owner only).
     */
    public function daily(): Response
    {
        $date = now('Asia/Jakarta')->toDateString();

        try {
            $transactions = $this->reportService->dailyTransactions($date);
        } catch (Throwable $exception) {
            report($exception);

            return Inertia::render('HalamanRekapPendapatan', [
                'summary' => null,
                'loadError' => 'Rekapitulasi pendapatan gagal diambil. Silakan coba lagi.',
            ]);
        }

        try {
            $summary = [
                'date' => $date,
                ...$this->reportService->summarize($transactions),
            ];
        } catch (Throwable $exception) {
            report($exception);

            return Inertia::render('HalamanRekapPendapatan', [
                'summary' => null,
                'loadError' => 'Perhitungan rekapitulasi gagal dilakukan. Silakan coba lagi.',
            ]);
        }

        return Inertia::render('HalamanRekapPendapatan', [
            'summary' => $summary,
        ]);
    }
}
