<?php

namespace App\Http\Controllers;

use App\Http\Requests\PreviewOrderRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateTableRequest;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Services\Sistem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class OrderController extends Controller
{
    public function __construct(
        private readonly Sistem $sistem,
    ) {}

    public function index(): Response
    {
        $menus = $this->sistem->ambilDaftarMenu()
            ->map(fn (Menu $menu) => $this->menuProps($menu));

        return Inertia::render('HalamanPemesanan', [
            'menus' => $menus,
            'transactions' => $this->todayTransactions(),
            'selected' => null,
        ]);
    }

    /**
     * Display one stored transaction for table-number editing (UC-03 A3).
     */
    public function show(Transaksi $transaksi): Response
    {
        $menus = $this->sistem->ambilDaftarMenu()
            ->map(fn (Menu $menu) => $this->menuProps($menu));

        return Inertia::render('HalamanPemesanan', [
            'menus' => $menus,
            'transactions' => $this->todayTransactions(),
            'selected' => $this->transactionProps(
                $this->sistem->ambilDetailTransaksi($transaksi->idTransaksi),
            ),
        ]);
    }

    /**
     * Today's stored transactions for the "Tersimpan" list without loading item details.
     *
     * @return array<int, array<string, mixed>>
     */
    private function todayTransactions(): array
    {
        $today = now('Asia/Jakarta')->toDateString();

        return Transaksi::ambilTransaksiByTanggal($today)
            ->take(50)
            ->values()
            ->map(fn (Transaksi $transaksi) => $this->transactionProps($transaksi))
            ->all();
    }

    /**
     * Preview order line items and total computed by the server (UC-03).
     */
    public function preview(PreviewOrderRequest $request): JsonResponse
    {
        $data = $request->validated();

        $items = collect($data['items'])->map(fn (array $item): array => [
            'idMenu' => (int) ($item['idMenu'] ?? $item['menu_id']),
            'jumlah' => (int) ($item['jumlah'] ?? $item['quantity']),
        ])->all();

        return response()->json(
            $this->sistem->kirimPesanan($items, (int) ($data['noMeja'] ?? 0)),
        );
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $items = collect($data['items'])->map(fn (array $item): array => [
            'menu_id' => (int) ($item['idMenu'] ?? $item['menu_id']),
            'quantity' => (int) ($item['jumlah'] ?? $item['quantity']),
        ])->all();

        try {
            $this->sistem->simpanPesanan($items, (int) $data['noMeja']);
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
            ->with('success', 'Pesanan berhasil disimpan.');
    }

    public function updateTable(Transaksi $transaksi, UpdateTableRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->sistem->ubahNomorMeja($transaksi->idTransaksi, (int) $data['noMeja']);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('orders.index')
                ->withErrors(['noMeja' => 'Nomor meja tidak dapat diperbarui untuk sementara waktu…']);
        }

        return redirect()
            ->route('orders.show', $transaksi, status: 303)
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
     * Detail items hanya disertakan saat relasinya sudah dimuat
     * (halaman detail transaksi), bukan pada daftar transaksi.
     *
     * @return array<string, mixed>
     */
    private function transactionProps(Transaksi $transaksi): array
    {
        $props = [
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
        ];

        if ($transaksi->relationLoaded('detailTransaksi')) {
            $props['detailTransaksi'] = $transaksi->detailTransaksi->map(fn ($detail) => [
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
            ])->all();
            $props['items'] = $transaksi->detailTransaksi->map(fn ($detail) => [
                'id' => $detail->idDetail,
                'menu_name' => $detail->menu?->nama,
                'unit_price' => $detail->hargaSatuan,
                'quantity' => $detail->jumlah,
                'subtotal' => $detail->subtotal,
            ])->all();
        }

        return $props;
    }
}
