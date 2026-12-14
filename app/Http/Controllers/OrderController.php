<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateTableRequest;
use App\Models\Menu;
use App\Models\Transaksi;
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
        $menus = Menu::ambilSemuaMenu()
            ->map(fn (Menu $menu) => $this->menuProps($menu));

        $transactions = Transaksi::todayWib()
            ->with('detailTransaksi.menu')
            ->latest('tanggal')
            ->limit(50)
            ->get()
            ->map(fn (Transaksi $transaksi) => $this->transactionProps($transaksi));

        return Inertia::render('Orders', [
            'menus' => $menus,
            'transactions' => $transactions,
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $payNow = (bool) ($data['pay_now'] ?? false);

        $items = collect($data['items'])->map(fn (array $item): array => [
            'menu_id' => (int) ($item['idMenu'] ?? $item['menu_id']),
            'quantity' => (int) ($item['jumlah'] ?? $item['quantity']),
        ])->all();

        try {
            $this->orderService->createOrder(
                tableNumber: (int) $data['noMeja'],
                items: $items,
                createdBy: (int) $request->user()->getKey(),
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

    public function updateTable(Transaksi $transaksi, UpdateTableRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->orderService->updateTableNumber(
                transaction: $transaksi,
                tableNumber: (int) $data['noMeja'],
            );
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('orders.index')
                ->withErrors(['noMeja' => 'Nomor meja tidak dapat diperbarui untuk sementara waktu…']);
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
            'idMenu' => $menu->idMenu,
            'id' => $menu->idMenu,
            'nama' => $menu->nama,
            'name' => $menu->nama,
            'harga' => $menu->harga,
            'price' => $menu->harga,
            'kategori' => $menu->kategori,
            'category' => $menu->kategori,
        ];
    }

    /**
     * Map transaction model to props for Inertia.
     *
     * @return array<string, mixed>
     */
    private function transactionProps(Transaksi $transaksi): array
    {
        return [
            'idTransaksi' => $transaksi->idTransaksi,
            'id' => $transaksi->idTransaksi,
            'idAkun' => $transaksi->idAkun,
            'tanggal' => $transaksi->tanggal?->toISOString(),
            'noMeja' => $transaksi->noMeja,
            'totalHarga' => $transaksi->totalHarga,
            'statusPembayaran' => $transaksi->statusPembayaran,
            // Alias lama untuk kompatibilitas frontend.
            'code' => $transaksi->idTransaksi,
            'table_number' => $transaksi->noMeja,
            'transaction_date' => $transaksi->tanggal?->toDateString(),
            'total_amount' => $transaksi->totalHarga,
            'payment_status' => $transaksi->statusPembayaran,
            'created_at' => $transaksi->tanggal?->toISOString(),
            'detailTransaksi' => $transaksi->detailTransaksi->map(fn ($detail) => [
                'idDetail' => $detail->idDetail,
                'id' => $detail->idDetail,
                'idTransaksi' => $detail->idTransaksi,
                'idMenu' => $detail->idMenu,
                'hargaSatuan' => $detail->hargaSatuan,
                'jumlah' => $detail->jumlah,
                'subtotal' => $detail->subtotal,
                'menu_name' => $detail->menu?->nama,
                'nama' => $detail->menu?->nama,
                'unit_price' => $detail->hargaSatuan,
                'quantity' => $detail->jumlah,
            ])->all(),
            'items' => $transaksi->detailTransaksi->map(fn ($detail) => [
                'id' => $detail->idDetail,
                'menu_name' => $detail->menu?->nama,
                'unit_price' => $detail->hargaSatuan,
                'quantity' => $detail->jumlah,
                'subtotal' => $detail->subtotal,
            ])->all(),
        ];
    }
}
