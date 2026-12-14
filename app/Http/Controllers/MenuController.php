<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMenuRequest;
use App\Http\Requests\UpdateMenuRequest;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class MenuController extends Controller
{
    /**
     * Display a listing of menus.
     */
    public function index(): Response
    {
        $menus = Menu::ambilSemuaMenu()
            ->map(fn (Menu $menu) => $this->menuProps($menu));

        return Inertia::render('HalamanKelolaMenu', [
            'menus' => $menus,
        ]);
    }

    /**
     * Show the form for editing the specified menu.
     */
    public function edit(Menu $menu): Response
    {
        $menus = Menu::ambilSemuaMenu()
            ->map(fn (Menu $m) => $this->menuProps($m));

        return Inertia::render('HalamanKelolaMenu', [
            'menus' => $menus,
            'editing' => $this->menuProps($menu),
        ]);
    }

    /**
     * Store a newly created menu in storage.
     */
    public function store(StoreMenuRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            Menu::create([
                'nama' => $data['nama'],
                'harga' => $data['harga'],
                'kategori' => $data['kategori'],
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('menus.index')
                ->withInput()
                ->withErrors(['menu' => 'Data menu gagal disimpan. Silakan coba lagi.']);
        }

        return redirect()
            ->route('menus.index', status: 303)
            ->with('success', 'Menu berhasil ditambahkan.');
    }

    /**
     * Update the specified menu in storage.
     */
    public function update(UpdateMenuRequest $request, Menu $menu): RedirectResponse
    {
        $data = $request->validated();

        try {
            $menu->update([
                'nama' => $data['nama'],
                'harga' => $data['harga'],
                'kategori' => $data['kategori'],
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('menus.index')
                ->withInput()
                ->withErrors(['menu' => 'Perubahan data menu gagal disimpan. Silakan coba lagi.']);
        }

        return redirect()
            ->route('menus.index', status: 303)
            ->with('success', 'Menu berhasil diperbarui.');
    }

    /**
     * Remove the specified menu from storage (soft delete).
     */
    public function destroy(Menu $menu): RedirectResponse
    {
        if ($menu->isUsedInTransactions()) {
            return redirect()
                ->route('menus.index', status: 303)
                ->withErrors(['menu' => 'Menu tidak dapat dihapus karena sudah digunakan dalam transaksi.']);
        }

        try {
            $menu->delete();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('menus.index')
                ->withErrors(['menu' => 'Data menu gagal dihapus. Silakan coba lagi.']);
        }

        return redirect()
            ->route('menus.index', status: 303)
            ->with('success', 'Menu berhasil dihapus.');
    }

    /**
     * Map menu model to props for Inertia.
     *
     * Prop lama (id/name/price/category) dipertahankan sebagai alias agar
     * kontrak frontend yang sudah ada tetap bekerja, sedangkan prop baru
     * memakai nama struktur database.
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
}
