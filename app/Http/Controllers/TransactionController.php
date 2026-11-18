<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class TransactionController extends Controller
{
    /**
     * Display the transaction history.
     */
    public function index(Request $request): Response
    {
        return $this->renderHistory($request);
    }

    /**
     * Display a single stored transaction without changing any data.
     */
    public function show(Request $request, Transaction $transaction): Response
    {
        return $this->renderHistory(
            $request,
            $transaction->load(['items', 'creator']),
        );
    }

    /**
     * Render the history list, optionally with one transaction opened as detail.
     */
    private function renderHistory(Request $request, ?Transaction $selected = null): Response
    {
        $filterDate = $this->filterDate($request);

        try {
            $transactions = Transaction::query()
                ->with(['items', 'creator'])
                ->when($filterDate !== null, fn ($query) => $query->onDate($filterDate))
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Transaction $transaction) => $this->transactionProps($transaction));
        } catch (Throwable $exception) {
            report($exception);

            return Inertia::render('Transactions', [
                'transactions' => null,
                'filterDate' => $filterDate,
                'selected' => $selected !== null ? $this->transactionProps($selected) : null,
                'loadError' => 'Riwayat transaksi tidak dapat ditampilkan untuk sementara waktu…',
            ]);
        }

        return Inertia::render('Transactions', [
            'transactions' => $transactions,
            'filterDate' => $filterDate,
            'selected' => $selected !== null ? $this->transactionProps($selected) : null,
        ]);
    }

    /**
     * Return a valid Y-m-d filter date or null when the query value is absent/invalid.
     */
    private function filterDate(Request $request): ?string
    {
        $raw = $request->query('date');

        if (! is_string($raw) || $raw === '') {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $raw);
        } catch (Throwable) {
            return null;
        }

        return $parsed->format('Y-m-d') === $raw ? $raw : null;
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
        ];
    }
}
