<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    /**
     * Create a new transaction from the given order payload.
     *
     * All calculation is performed server-side using prices from the database.
     * Items are snapshotted (menu_name, unit_price) at the time of ordering.
     * When the customer pays immediately, the payment audit is written inside
     * the same database transaction as the order.
     *
     * @param  array<int, array{menu_id: int, quantity: int}>  $items
     */
    public function createOrder(int $tableNumber, array $items, int $createdBy, bool $payNow = false): Transaction
    {
        return DB::transaction(function () use ($tableNumber, $items, $createdBy, $payNow): Transaction {
            $menuIds = collect($items)->pluck('menu_id')->all();

            $menus = Menu::query()
                ->whereIn('id', $menuIds)
                ->get()
                ->keyBy('id');

            $transactionItems = [];
            $total = 0;

            foreach ($items as $item) {
                $menu = $menus->get($item['menu_id']);

                if ($menu === null) {
                    throw new \RuntimeException('Menu tidak ditemukan.');
                }

                $quantity = (int) $item['quantity'];
                $unitPrice = (int) $menu->price;
                $subtotal = $unitPrice * $quantity;

                $transactionItems[] = [
                    'menu_id' => $menu->id,
                    'menu_name' => $menu->name,
                    'unit_price' => $unitPrice,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ];

                $total += $subtotal;
            }

            $transaction = Transaction::create([
                'table_number' => $tableNumber,
                'transaction_date' => now('Asia/Jakarta')->toDateString(),
                'total_amount' => $total,
                'payment_status' => Transaction::STATUS_BELUM_LUNAS,
                'created_by' => $createdBy,
            ]);

            foreach ($transactionItems as $ti) {
                TransactionItem::create(array_merge($ti, [
                    'transaction_id' => $transaction->id,
                ]));
            }

            if ($payNow) {
                $this->paymentService->applyStatusChange(
                    transaction: $transaction,
                    status: Transaction::STATUS_LUNAS,
                    reason: 'Pembayaran diterima saat pemesanan.',
                    changedBy: $createdBy,
                );
            }

            return $transaction->load('items');
        });
    }

    /**
     * Update the table number of an existing transaction.
     *
     * Only the table number is changed; items, prices, and total remain untouched.
     */
    public function updateTableNumber(Transaction $transaction, int $tableNumber): Transaction
    {
        $transaction->update(['table_number' => $tableNumber]);

        return $transaction->fresh();
    }
}
