<?php

namespace App\Services;

use App\Models\Transaction;

class ReportService
{
    /**
     * Summarise all transactions for one WIB calendar day.
     *
     * @return array{date: string, total_amount: int, paid_amount: int, unpaid_amount: int, transaction_count: int}
     */
    public function dailySummary(?string $date = null): array
    {
        $date ??= now('Asia/Jakarta')->toDateString();

        $summary = Transaction::query()
            ->onDate($date)
            ->selectRaw(
                'COALESCE(SUM(total_amount), 0) AS total_amount, '.
                'COALESCE(SUM(CASE WHEN payment_status = ? THEN total_amount ELSE 0 END), 0) AS paid_amount, '.
                'COALESCE(SUM(CASE WHEN payment_status = ? THEN total_amount ELSE 0 END), 0) AS unpaid_amount, '.
                'COUNT(*) AS transaction_count',
                [Transaction::STATUS_LUNAS, Transaction::STATUS_BELUM_LUNAS],
            )
            ->first();

        return [
            'date' => $date,
            'total_amount' => (int) $summary->total_amount,
            'paid_amount' => (int) $summary->paid_amount,
            'unpaid_amount' => (int) $summary->unpaid_amount,
            'transaction_count' => (int) $summary->transaction_count,
        ];
    }
}
