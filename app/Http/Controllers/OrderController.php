<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateTableRequest;
use App\Models\Menu;
use App\Models\Transaction;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function index(): Response
    {
        $menus = Menu::query()
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(fn (Menu $menu) => $this->menuProps($menu));

        $transactions = Transaction::todayWib()
            ->with('items')
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (Transaction $transaction) => $this->transactionProps($transaction));

        return Inertia::render('Orders', [
            'menus' => $menus,
            'transactions' => $transactions,
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $payNow = (bool) ($data['pay_now'] ?? false);

        try {
            $this->orderService->createOrder(
                tableNumber: (int) $data['table_number'],
                items: $data['items'],
                createdBy: $request->user()->id,
                payNow: $payNow,
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('orders.index')
                ->withInput()
                ->withErrors(['items' => 'Pesanan tidak dapat disimpan untuk sementara waktu…']);
        }

        return redirect()
            ->route('orders.index', status: 303)
            ->with('success', $payNow
                ? 'Pesanan berhasil disimpan dan ditandai Lunas.'
                : 'Pesanan berhasil disimpan.');
    }

    public function updateTable(Transaction $transaction, UpdateTableRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->orderService->updateTableNumber(
                transaction: $transaction,
                tableNumber: (int) $data['table_number'],
            );
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('orders.index')
                ->withErrors(['table_number' => 'Nomor meja tidak dapat diperbarui untuk sementara waktu…']);
        }

        return redirect()
            ->route('orders.index', status: 303)
            ->with('success', 'Nomor meja berhasil diperbarui.');
    }

    /**
     * Map menu model to props for Inertia.
     *
     * @return array<string, mixed>
     */
    private function menuProps(Menu $menu): array
    {
        return [
            'id' => $menu->id,
            'name' => $menu->name,
            'price' => $menu->price,
            'category' => $menu->category,
            'description' => $menu->description,
            'image_path' => $menu->image_path,
            'image_url' => $menu->imageUrl(),
        ];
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
