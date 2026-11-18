<?php

namespace App\Services;

use App\Models\PaymentStatusHistory;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * Change the payment status of a stored transaction and record the audit row.
     *
     * The status update and its history row are written in the same database
     * transaction so a failure can never leave only one of them behind.
     */
    public function updateStatus(Transaction $transaction, string $status, string $reason, int $changedBy): Transaction
    {
        if (! in_array($status, [Transaction::STATUS_BELUM_LUNAS, Transaction::STATUS_LUNAS], true)) {
            throw ValidationException::withMessages([
                'payment_status' => 'Status pembayaran tidak valid.',
            ]);
        }

        return DB::transaction(function () use ($transaction, $status, $reason, $changedBy): Transaction {
            $locked = Transaction::query()
                ->lockForUpdate()
                ->find($transaction->getKey());

            if ($locked === null) {
                throw new ModelNotFoundException('Transaksi tidak ditemukan.');
            }

            if ($locked->payment_status === $status) {
                throw ValidationException::withMessages([
                    'payment_status' => "Status pembayaran sudah {$status}.",
                ]);
            }

            PaymentStatusHistory::create([
                'transaction_id' => $locked->id,
                'from_status' => $locked->payment_status,
                'to_status' => $status,
                'reason' => $reason,
                'changed_by' => $changedBy,
            ]);

            $locked->update(['payment_status' => $status]);

            return $locked->fresh(['items', 'paymentStatusHistories.changedBy']);
        });
    }
}
