<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePaymentRequest;
use App\Models\Transaction;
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
            $transactions = Transaction::query()
                ->with(['items', 'creator', 'paymentStatusHistories.changedBy'])
                ->latest('id')
                ->limit(100)
                ->get()
                ->map(fn (Transaction $transaction) => $this->transactionProps($transaction));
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
    public function update(UpdatePaymentRequest $request, Transaction $transaction): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->paymentService->updateStatus(
                transaction: $transaction,
                status: (string) $data['payment_status'],
                reason: (string) $data['reason'],
                changedBy: $request->user()->id,
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('payments.index')
                ->withInput()
                ->withErrors(['payment_status' => 'Status pembayaran tidak dapat diperbarui untuk sementara waktu…']);
        }

        return redirect()
            ->route('payments.index', status: 303)
            ->with('success', "Status {$transaction->code} berhasil diperbarui menjadi {$data['payment_status']}.");
    }

    /**
     * Map transaction model to props for Inertia.
     *
     * @return array<string, mixed>
     */
    private function transactionProps(Transaction $transaction): array
    {
        return [
            'id' => $transaction->id,
            'code' => $transaction->code,
            'table_number' => $transaction->table_number,
            'transaction_date' => $transaction->transaction_date->toDateString(),
            'total_amount' => $transaction->total_amount,
            'payment_status' => $transaction->payment_status,
            'created_at' => $transaction->created_at?->toISOString(),
            'creator' => $transaction->creator?->name,
            'items' => $transaction->items->map(fn ($item) => [
                'id' => $item->id,
                'menu_name' => $item->menu_name,
                'unit_price' => $item->unit_price,
                'quantity' => $item->quantity,
                'subtotal' => $item->subtotal,
            ])->all(),
            'histories' => $transaction->paymentStatusHistories
                ->sortByDesc('id')
                ->values()
                ->map(fn ($history) => [
                    'id' => $history->id,
                    'from_status' => $history->from_status,
                    'to_status' => $history->to_status,
                    'reason' => $history->reason,
                    'changed_by' => $history->changedBy?->name,
                    'created_at' => $history->created_at?->toISOString(),
                ])
                ->all(),
        ];
    }
}
