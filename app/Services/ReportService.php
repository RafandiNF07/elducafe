<?php

namespace App\Services;

use App\Models\Transaksi;
use App\Support\Money;

class ReportService
{
    /**
     * Summarise all transactions for one WIB calendar day.
     *
     * @return array{date: string, total_amount: string, paid_amount: string, unpaid_amount: string, transaction_count: int}
     */
    public function dailySummary(?string $date = null): array
    {
        $date ??= now('Asia/Jakarta')->toDateString();

        $summary = Transaksi::query()
            ->onDate($date)
            ->selectRaw(
                'COALESCE(SUM("totalHarga"), 0) AS total_amount, '.
                'COALESCE(SUM(CASE WHEN "statusPembayaran" = ? THEN "totalHarga" ELSE 0 END), 0) AS paid_amount, '.
                'COALESCE(SUM(CASE WHEN "statusPembayaran" = ? THEN "totalHarga" ELSE 0 END), 0) AS unpaid_amount, '.
                'COUNT(*) AS transaction_count',
                [Transaksi::STATUS_LUNAS, Transaksi::STATUS_BELUM_LUNAS],
            )
            ->first();

        return [
            'date' => $date,
            'total_amount' => Money::fromCents(Money::toCents((string) $summary->total_amount)),
            'paid_amount' => Money::fromCents(Money::toCents((string) $summary->paid_amount)),
            'unpaid_amount' => Money::fromCents(Money::toCents((string) $summary->unpaid_amount)),
            'transaction_count' => (int) $summary->transaction_count,
        ];
    }
}
