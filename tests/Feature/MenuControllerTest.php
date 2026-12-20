<?php

use App\Models\Akun;
use App\Models\Menu;
use App\Services\Sistem;

it('menampilkan halaman menu dengan daftar menu untuk owner', function () {
    $owner = Akun::factory()->owner()->create();

    Menu::factory()->count(3)->create();

    $this->actingAs($owner)
        ->get(route('menus.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('HalamanKelolaMenu')
            ->where('auth.user.role', 'owner')
            ->has('menus', 3)
            ->where('formDefaults.nama', '')
            ->where('formDefaults.kategori', Menu::KATEGORI_MAKANAN)
        );
});

it('menolak akses menu untuk pegawai', function () {
    $pegawai = Akun::factory()->pegawai()->create();

    $this->actingAs($pegawai)
        ->get(route('menus.index'))
        ->assertForbidden();
});

it('menampilkan halaman edit dengan data menu untuk owner', function () {
    $owner = Akun::factory()->owner()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($owner)
        ->get(route('menus.edit', $menu))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('HalamanKelolaMenu')
            ->where('editing.id', $menu->idMenu)
            ->where('editing.name', $menu->nama)
            ->where('editing.price', $menu->harga)
            ->where('editing.category', $menu->kategori)
        );
});

it('menolak akses edit menu untuk pegawai', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)
        ->get(route('menus.edit', $menu))
        ->assertForbidden();
});

it('berhasil menambah menu baru dengan data lengkap', function () {
    $owner = Akun::factory()->owner()->create();

    $payload = [
        'nama' => 'Es Kopi',
        'harga' => 12000,
        'kategori' => Menu::KATEGORI_MINUMAN,
    ];

    $this->actingAs($owner)
        ->post(route('menus.store'), $payload)
        ->assertStatus(303)
        ->assertRedirect(route('menus.index'));

    $this->assertDatabaseHas('menu', [
        'nama' => 'Es Kopi',
        'harga' => '12000.00',
        'kategori' => Menu::KATEGORI_MINUMAN,
    ]);
});

it('menolak menu dengan nama duplikat', function () {
    $owner = Akun::factory()->owner()->create();
    Menu::factory()->create(['nama' => 'Nasi Goreng']);

    $payload = [
        'nama' => 'Nasi Goreng',
        'harga' => 15000,
        'kategori' => Menu::KATEGORI_MAKANAN,
    ];

    $this->actingAs($owner)
        ->post(route('menus.store'), $payload)
        ->assertSessionHasErrors(['nama']);
});

it('menolak menu tanpa nama melalui Sistem::validasiDataMenu (SD-11)', function () {
    $owner = Akun::factory()->owner()->create();

    $this->partialMock(Sistem::class, function ($mock) {
        $mock->shouldReceive('tambahMenu')->once()->passthru();
        $mock->shouldReceive('validasiDataMenu')->once()->passthru();
    });

    $this->actingAs($owner)
        ->post(route('menus.store'), ['harga' => 10000, 'kategori' => Menu::KATEGORI_MAKANAN])
        ->assertSessionHasErrors(['nama']);
});

it('menolak menu dengan harga nol atau negatif', function (int $harga) {
    $owner = Akun::factory()->owner()->create();

    $payload = [
        'nama' => 'Menu Test',
        'harga' => $harga,
        'kategori' => Menu::KATEGORI_MAKANAN,
    ];

    $this->actingAs($owner)
        ->post(route('menus.store'), $payload)
        ->assertSessionHasErrors(['harga']);
})->with([[0], [-1000]]);

it('menolak menu dengan kategori tidak valid', function () {
    $owner = Akun::factory()->owner()->create();

    $payload = [
        'nama' => 'Menu Test',
        'harga' => 10000,
        'kategori' => 'Snack',
    ];

    $this->actingAs($owner)
        ->post(route('menus.store'), $payload)
        ->assertSessionHasErrors(['kategori']);
});

it('berhasil mengubah menu', function () {
    $owner = Akun::factory()->owner()->create();
    $menu = Menu::factory()->create();

    $payload = [
        'nama' => 'Nasi Goreng Updated',
        'harga' => 18000,
        'kategori' => Menu::KATEGORI_MAKANAN,
    ];

    $this->actingAs($owner)
        ->put(route('menus.update', $menu), $payload)
        ->assertStatus(303)
        ->assertRedirect(route('menus.index'));

    $this->assertDatabaseHas('menu', [
        'idMenu' => $menu->idMenu,
        'nama' => 'Nasi Goreng Updated',
        'harga' => '18000.00',
    ]);
});

it('menolak mengubah menu dengan nama duplikat milik menu lain', function () {
    $owner = Akun::factory()->owner()->create();
    Menu::factory()->create(['nama' => 'Nasi Goreng']);
    $menu2 = Menu::factory()->create(['nama' => 'Mie Goreng']);

    $payload = [
        'nama' => 'Nasi Goreng',
        'harga' => 20000,
        'kategori' => Menu::KATEGORI_MAKANAN,
    ];

    $this->actingAs($owner)
        ->put(route('menus.update', $menu2), $payload)
        ->assertSessionHasErrors(['nama']);
});

it('berhasil menghapus menu (soft delete)', function () {
    $owner = Akun::factory()->owner()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($owner)
        ->delete(route('menus.destroy', $menu))
        ->assertStatus(303)
        ->assertRedirect(route('menus.index'));

    $this->assertSoftDeleted('menu', ['idMenu' => $menu->idMenu], null, 'deletedAt');
});

it('menghapus menu yang sudah dipakai transaksi dengan soft delete', function () {
    $owner = Akun::factory()->owner()->create();
    $menu = Menu::factory()->usedInTransactions()->create();

    $this->actingAs($owner)
        ->delete(route('menus.destroy', $menu))
        ->assertStatus(303)
        ->assertRedirect(route('menus.index'));

    $this->assertSoftDeleted('menu', ['idMenu' => $menu->idMenu], null, 'deletedAt');
    expect(Menu::withTrashed()->find($menu->idMenu))->not->toBeNull();
});

it('menolak menambah menu untuk pegawai', function () {
    $pegawai = Akun::factory()->pegawai()->create();

    $this->actingAs($pegawai)
        ->post(route('menus.store'), [
            'nama' => 'Menu Test',
            'harga' => 10000,
            'kategori' => Menu::KATEGORI_MAKANAN,
        ])
        ->assertForbidden();
});

it('menolak mengubah menu untuk pegawai', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)
        ->put(route('menus.update', $menu), [
            'nama' => 'Updated',
            'harga' => 20000,
            'kategori' => Menu::KATEGORI_MAKANAN,
        ])
        ->assertForbidden();
});

it('menolak menghapus menu untuk pegawai', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)
        ->delete(route('menus.destroy', $menu))
        ->assertForbidden();
});

it('menampilkan pesan error saat penyimpanan menu gagal (UC-02 E2)', function () {
    $owner = Akun::factory()->owner()->create();

    $this->mock(Sistem::class, function ($mock) {
        $mock->shouldReceive('tambahMenu')
            ->once()
            ->andThrow(new RuntimeException('database tidak tersedia'));
    });

    $response = $this->actingAs($owner)->post(route('menus.store'), [
        'nama' => 'Menu Uji',
        'harga' => 10000,
        'kategori' => Menu::KATEGORI_MAKANAN,
    ]);

    $response->assertRedirect(route('menus.index'))
        ->assertSessionHasErrors([
            'menu' => 'Data menu gagal disimpan. Silakan coba lagi.',
        ]);
});

it('menampilkan flash success setelah menambah menu', function () {
    $owner = Akun::factory()->owner()->create();

    $payload = [
        'nama' => 'Es Teh',
        'harga' => 5000,
        'kategori' => Menu::KATEGORI_MINUMAN,
    ];

    $this->actingAs($owner)
        ->post(route('menus.store'), $payload)
        ->assertSessionHas('success', 'Menu berhasil ditambahkan.');
});

it('menampilkan flash success setelah mengubah menu', function () {
    $owner = Akun::factory()->owner()->create();
    $menu = Menu::factory()->create();

    $payload = [
        'nama' => 'Es Teh Manis',
        'harga' => 6000,
        'kategori' => Menu::KATEGORI_MINUMAN,
    ];

    $this->actingAs($owner)
        ->put(route('menus.update', $menu), $payload)
        ->assertSessionHas('success', 'Menu berhasil diperbarui.');
});

it('menampilkan flash success setelah menghapus menu', function () {
    $owner = Akun::factory()->owner()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($owner)
        ->delete(route('menus.destroy', $menu))
        ->assertSessionHas('success', 'Menu berhasil dihapus.');
});

it('mengizinkan nama yang sama untuk menu yang sudah dihapus (trashed)', function () {
    $owner = Akun::factory()->owner()->create();
    $oldMenu = Menu::factory()->create(['nama' => 'Nasi Goreng']);
    $oldMenu->delete();

    $payload = [
        'nama' => 'Nasi Goreng',
        'harga' => 15000,
        'kategori' => Menu::KATEGORI_MAKANAN,
    ];

    $this->actingAs($owner)
        ->post(route('menus.store'), $payload)
        ->assertStatus(303)
        ->assertRedirect(route('menus.index'));

    $this->assertDatabaseHas('menu', [
        'nama' => 'Nasi Goreng',
        'deletedAt' => null,
    ]);
});

it('trim nama menu sebelum menyimpan', function () {
    $owner = Akun::factory()->owner()->create();

    $payload = [
        'nama' => '  Es Kopi   ',
        'harga' => 12000,
        'kategori' => Menu::KATEGORI_MINUMAN,
    ];

    $this->actingAs($owner)
        ->post(route('menus.store'), $payload)
        ->assertStatus(303)
        ->assertRedirect(route('menus.index'));

    $this->assertDatabaseHas('menu', [
        'nama' => 'Es Kopi',
    ]);
});
