<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMenuRequest;
use App\Http\Requests\UpdateMenuRequest;
use App\Models\Menu;
use App\Services\Sistem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class MenuController extends Controller
{
    public function __construct(
        private readonly Sistem $sistem,
    ) {}

    /**
     * Display a listing of menus.
     */
    public function index(): Response
    {
        $menus = $this->sistem->ambilDaftarMenu()
            ->map(fn (Menu $menu) => $this->menuProps($menu));

        return Inertia::render('HalamanKelolaMenu', [
            'menus' => $menus,
            'formDefaults' => $this->sistem->mintaFormulirMenu(),
        ]);
    }

    /**
     * Show the form for editing the specified menu.
     */
    public function edit(Menu $menu): Response
    {
        $menus = $this->sistem->ambilDaftarMenu()
            ->map(fn (Menu $m) => $this->menuProps($m));

        return Inertia::render('HalamanKelolaMenu', [
            'menus' => $menus,
            'editing' => $this->menuProps($menu),
            'formDefaults' => $this->sistem->mintaFormulirMenu(),
        ]);
    }

    /**
     * Store a newly created menu in storage.
     */
    public function store(StoreMenuRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $nama = is_scalar($data['nama'] ?? null) ? (string) $data['nama'] : '';
        $harga = is_scalar($data['harga'] ?? null) ? (string) $data['harga'] : '';
        $kategori = is_scalar($data['kategori'] ?? null) ? (string) $data['kategori'] : '';

        try {
            $this->sistem->tambahMenu($nama, $harga, $kategori);
        } catch (ValidationException $exception) {
            throw $exception;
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
        $nama = is_scalar($data['nama'] ?? null) ? (string) $data['nama'] : '';
        $harga = is_scalar($data['harga'] ?? null) ? (string) $data['harga'] : '';
        $kategori = is_scalar($data['kategori'] ?? null) ? (string) $data['kategori'] : '';

        try {
            $this->sistem->ubahMenu($menu->idMenu, $nama, $harga, $kategori);
        } catch (ValidationException $exception) {
            throw $exception;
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
        try {
            $this->sistem->hapusMenu($menu->idMenu);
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
