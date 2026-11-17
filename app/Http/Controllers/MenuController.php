<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMenuRequest;
use App\Http\Requests\UpdateMenuRequest;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class MenuController extends Controller
{
    /**
     * Display a listing of menus.
     */
    public function index(): Response
    {
        $menus = Menu::query()
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(fn (Menu $menu) => $this->menuProps($menu));

        return Inertia::render('Menus', [
            'menus' => $menus,
        ]);
    }

    /**
     * Show the form for editing the specified menu.
     */
    public function edit(Menu $menu): Response
    {
        $menus = Menu::query()
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(fn (Menu $m) => $this->menuProps($m));

        return Inertia::render('Menus', [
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

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('menu-images', 'menu_image');
        }

        Menu::create(array_merge($data, [
            'image_path' => $imagePath,
        ]));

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

        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($menu->image_path !== null) {
                try {
                    Storage::disk('menu_image')->delete($menu->image_path);
                } catch (\Throwable) {
                    // Ignore delete failures; file may already be gone
                }
            }

            $data['image_path'] = $request->file('image')->store('menu-images', 'menu_image');
        }

        $menu->update($data);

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

        $menu->delete();

        // Optionally delete image file on soft delete
        if ($menu->image_path !== null) {
            try {
                Storage::disk('menu_image')->delete($menu->image_path);
            } catch (\Throwable) {
                // Ignore delete failures
            }
        }

        return redirect()
            ->route('menus.index', status: 303)
            ->with('success', 'Menu berhasil dihapus.');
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
            'created_at' => $menu->created_at?->toISOString(),
            'updated_at' => $menu->updated_at?->toISOString(),
        ];
    }
}
