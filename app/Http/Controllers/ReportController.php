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
        try {
            $summary = $this->reportService->dailySummary();
        } catch (Throwable $exception) {
            report($exception);

            return Inertia::render('HalamanRekapPendapatan', [
                'summary' => null,
                'loadError' => 'Rekapitulasi tidak dapat ditampilkan untuk sementara waktu…',
            ]);
        }

        return Inertia::render('HalamanRekapPendapatan', [
            'summary' => $summary,
        ]);
    }
}
