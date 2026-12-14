<?php

namespace App\Services;

use App\Models\Transaksi;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;

class ReportService
{
    /**
     * Ambil seluruh transaksi pada satu hari WIB.
     *
     * @return Collection<int, Transaksi>
     */
    public function dailyTransactions(?string $date = null): Collection
    {
        $date ??= now('Asia/Jakarta')->toDateString();

        return Transaksi::query()
            ->onDate($date)
            ->get();
    }

    /**
     * Hitung tiga nilai rekapitulasi dari daftar transaksi.
     *
     * @param  Collection<int, Transaksi>  $transactions
     * @return array{total_amount: string, paid_amount: string, unpaid_amount: string, transaction_count: int}
     */
    public function summarize(Collection $transactions): array
    {
        $totalCents = 0;
        $paidCents = 0;
        $unpaidCents = 0;

        foreach ($transactions as $transaksi) {
            $cents = Money::toCents((string) $transaksi->totalHarga);
            $totalCents += $cents;

            if ($transaksi->statusPembayaran === Transaksi::STATUS_LUNAS) {
                $paidCents += $cents;
            } elseif ($transaksi->statusPembayaran === Transaksi::STATUS_BELUM_LUNAS) {
                $unpaidCents += $cents;
            }
        }

        return [
            'total_amount' => Money::fromCents($totalCents),
            'paid_amount' => Money::fromCents($paidCents),
            'unpaid_amount' => Money::fromCents($unpaidCents),
            'transaction_count' => $transactions->count(),
        ];
    }

    /**
     * Summarise all transactions for one WIB calendar day.
     *
     * @return array{date: string, total_amount: string, paid_amount: string, unpaid_amount: string, transaction_count: int}
     */
    public function dailySummary(?string $date = null): array
    {
        $date ??= now('Asia/Jakarta')->toDateString();

        return [
            'date' => $date,
            ...$this->summarize($this->dailyTransactions($date)),
        ];
    }
}
