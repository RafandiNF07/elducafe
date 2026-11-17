<?php

use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class)->in('Feature');

beforeEach(function () {
    Storage::fake('menu_image');
});

afterEach(function () {
    Storage::disk('menu_image')->deleteDirectory('menu-images');
});

it('menampilkan halaman menu dengan daftar menu untuk owner', function () {
    $owner = User::factory()->owner()->create();

    Menu::factory()->count(3)->create();

    $this->actingAs($owner)
        ->get(route('menus.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Menus')
            ->where('auth.user.role', User::ROLE_OWNER)
            ->has('menus', 3)
        );
});

it('menolak akses menu untuk pegawai', function () {
    $pegawai = User::factory()->pegawai()->create();

    $this->actingAs($pegawai)
        ->get(route('menus.index'))
        ->assertForbidden();
});

it('menampilkan halaman edit dengan data menu untuk owner', function () {
    $owner = User::factory()->owner()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($owner)
        ->get(route('menus.edit', $menu))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Menus')
            ->where('editing.id', $menu->id)
            ->where('editing.name', $menu->name)
            ->where('editing.price', $menu->price)
            ->where('editing.category', $menu->category)
        );
});

it('menolak akses edit menu untuk pegawai', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)
        ->get(route('menus.edit', $menu))
        ->assertForbidden();
});

it('berhasil menambah menu baru dengan data lengkap', function () {
    $owner = User::factory()->owner()->create();

    $payload = [
        'name' => 'Es Kopi',
        'price' => 12000,
        'category' => Menu::CATEGORY_MINUMAN,
        'description' => 'Kopi susu gula aren',
    ];

    $this->actingAs($owner)
        ->post(route('menus.store'), $payload)
        ->assertStatus(303)
        ->assertRedirect(route('menus.index'));

    $this->assertDatabaseHas('menus', [
        'name' => 'Es Kopi',
        'price' => 12000,
        'category' => Menu::CATEGORY_MINUMAN,
        'description' => 'Kopi susu gula aren',
    ]);
});

it('berhasil menambah menu dengan gambar', function () {
    $owner = User::factory()->owner()->create();

    $image = UploadedFile::fake()->create('menu.jpg', 100, 'image/jpeg');

    $payload = [
        'name' => 'Nasi Goreng Spesial',
        'price' => 20000,
        'category' => Menu::CATEGORY_MAKANAN,
        'image' => $image,
    ];

    $this->actingAs($owner)
        ->post(route('menus.store'), $payload)
        ->assertStatus(303)
        ->assertRedirect(route('menus.index'));

    $menu = Menu::query()->where('name', 'Nasi Goreng Spesial')->first();
    expect($menu)->not->toBeNull();
    expect($menu->image_path)->toBe('menu-images/'.$image->hashName());

    Storage::disk('menu_image')->assertExists($menu->image_path);
});

it('menolak menu dengan nama duplikat', function () {
    $owner = User::factory()->owner()->create();
    Menu::factory()->create(['name' => 'Nasi Goreng']);

    $payload = [
        'name' => 'Nasi Goreng',
        'price' => 15000,
        'category' => Menu::CATEGORY_MAKANAN,
    ];

    $this->actingAs($owner)
        ->post(route('menus.store'), $payload)
        ->assertSessionHasErrors(['name']);
});

it('menolak menu tanpa nama', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->post(route('menus.store'), ['price' => 10000, 'category' => Menu::CATEGORY_MAKANAN])
        ->assertSessionHasErrors(['name']);
});

it('menolak menu dengan harga nol atau negatif', function (int $price) {
    $owner = User::factory()->owner()->create();

    $payload = [
        'name' => 'Menu Test',
        'price' => $price,
        'category' => Menu::CATEGORY_MAKANAN,
    ];

    $this->actingAs($owner)
        ->post(route('menus.store'), $payload)
        ->assertSessionHasErrors(['price']);
})->with([[0], [-1000]]);

it('menolak menu dengan kategori tidak valid', function () {
    $owner = User::factory()->owner()->create();

    $payload = [
        'name' => 'Menu Test',
        'price' => 10000,
        'category' => 'Snack',
    ];

    $this->actingAs($owner)
        ->post(route('menus.store'), $payload)
        ->assertSessionHasErrors(['category']);
});

it('berhasil mengubah menu tanpa mengganti gambar', function () {
    $owner = User::factory()->owner()->create();
    $menu = Menu::factory()->create();

    $payload = [
        'name' => 'Nasi Goreng Updated',
        'price' => 18000,
        'category' => Menu::CATEGORY_MAKANAN,
    ];

    $this->actingAs($owner)
        ->put(route('menus.update', $menu), $payload)
        ->assertStatus(303)
        ->assertRedirect(route('menus.index'));

    $this->assertDatabaseHas('menus', [
        'id' => $menu->id,
        'name' => 'Nasi Goreng Updated',
        'price' => 18000,
    ]);
});

it('berhasil mengganti gambar menu dan menghapus gambar lama', function () {
    $owner = User::factory()->owner()->create();
    $menu = Menu::factory()->create(['image_path' => 'menu-images/old.jpg']);

    Storage::disk('menu_image')->put('menu-images/old.jpg', 'old content');

    $newImage = UploadedFile::fake()->create('new.jpg', 100, 'image/jpeg');

    $payload = [
        'name' => $menu->name,
        'price' => $menu->price,
        'category' => $menu->category,
        'image' => $newImage,
    ];

    $this->actingAs($owner)
        ->put(route('menus.update', $menu), $payload)
        ->assertStatus(303)
        ->assertRedirect(route('menus.index'));

    Storage::disk('menu_image')->assertMissing('menu-images/old.jpg');
    Storage::disk('menu_image')->assertExists('menu-images/'.$newImage->hashName());
});

it('menolak mengubah menu dengan nama duplikat milik menu lain', function () {
    $owner = User::factory()->owner()->create();
    $menu1 = Menu::factory()->create(['name' => 'Nasi Goreng']);
    $menu2 = Menu::factory()->create(['name' => 'Mie Goreng']);

    $payload = [
        'name' => 'Nasi Goreng',
        'price' => 20000,
        'category' => Menu::CATEGORY_MAKANAN,
    ];

    $this->actingAs($owner)
        ->put(route('menus.update', $menu2), $payload)
        ->assertSessionHasErrors(['name']);
});

it('berhasil menghapus menu (soft delete)', function () {
    $owner = User::factory()->owner()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($owner)
        ->delete(route('menus.destroy', $menu))
        ->assertStatus(303)
        ->assertRedirect(route('menus.index'));

    $this->assertSoftDeleted('menus', ['id' => $menu->id]);
});

it('menolak menghapus menu yang sudah dipakai transaksi', function () {
    $owner = User::factory()->owner()->create();
    $menu = Menu::factory()->usedInTransactions()->create();

    $this->actingAs($owner)
        ->delete(route('menus.destroy', $menu))
        ->assertStatus(303)
        ->assertRedirect(route('menus.index'))
        ->assertSessionHasErrors(['menu']);

    $this->assertDatabaseHas('menus', [
        'id' => $menu->id,
        'deleted_at' => null,
    ]);
});

it('menghapus file gambar saat menu dihapus permanen', function () {
    $owner = User::factory()->owner()->create();
    $menu = Menu::factory()->create(['image_path' => 'menu-images/test.jpg']);

    Storage::disk('menu_image')->put('menu-images/test.jpg', 'test content');

    $this->actingAs($owner)
        ->delete(route('menus.destroy', $menu));

    Storage::disk('menu_image')->assertMissing('menu-images/test.jpg');
});

it('menolak menambah menu untuk pegawai', function () {
    $pegawai = User::factory()->pegawai()->create();

    $this->actingAs($pegawai)
        ->post(route('menus.store'), [
            'name' => 'Menu Test',
            'price' => 10000,
            'category' => Menu::CATEGORY_MAKANAN,
        ])
        ->assertForbidden();
});

it('menolak mengubah menu untuk pegawai', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)
        ->put(route('menus.update', $menu), [
            'name' => 'Updated',
            'price' => 20000,
            'category' => Menu::CATEGORY_MAKANAN,
        ])
        ->assertForbidden();
});

it('menolak menghapus menu untuk pegawai', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)
        ->delete(route('menus.destroy', $menu))
        ->assertForbidden();
});

it('menolak gambar dengan format tidak valid', function () {
    $owner = User::factory()->owner()->create();

    $file = UploadedFile::fake()->create('document.pdf', 100);

    $payload = [
        'name' => 'Menu Test',
        'price' => 10000,
        'category' => Menu::CATEGORY_MAKANAN,
        'image' => $file,
    ];

    $this->actingAs($owner)
        ->post(route('menus.store'), $payload)
        ->assertSessionHasErrors(['image']);
});

it('menolak gambar lebih dari 2 MB', function () {
    $owner = User::factory()->owner()->create();

    $file = UploadedFile::fake()->create('large.jpg', 3000, 'image/jpeg');

    $payload = [
        'name' => 'Menu Test',
        'price' => 10000,
        'category' => Menu::CATEGORY_MAKANAN,
        'image' => $file,
    ];

    $this->actingAs($owner)
        ->post(route('menus.store'), $payload)
        ->assertSessionHasErrors(['image']);
});

it('menampilkan flash success setelah menambah menu', function () {
    $owner = User::factory()->owner()->create();

    $payload = [
        'name' => 'Es Teh',
        'price' => 5000,
        'category' => Menu::CATEGORY_MINUMAN,
    ];

    $this->actingAs($owner)
        ->post(route('menus.store'), $payload)
        ->assertSessionHas('success', 'Menu berhasil ditambahkan.');
});

it('menampilkan flash success setelah mengubah menu', function () {
    $owner = User::factory()->owner()->create();
    $menu = Menu::factory()->create();

    $payload = [
        'name' => 'Es Teh Manis',
        'price' => 6000,
        'category' => Menu::CATEGORY_MINUMAN,
    ];

    $this->actingAs($owner)
        ->put(route('menus.update', $menu), $payload)
        ->assertSessionHas('success', 'Menu berhasil diperbarui.');
});

it('menampilkan flash success setelah menghapus menu', function () {
    $owner = User::factory()->owner()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($owner)
        ->delete(route('menus.destroy', $menu))
        ->assertSessionHas('success', 'Menu berhasil dihapus.');
});

it('mengizinkan nama yang sama untuk menu yang sudah dihapus (trashed)', function () {
    $owner = User::factory()->owner()->create();
    $oldMenu = Menu::factory()->create(['name' => 'Nasi Goreng']);
    $oldMenu->delete();

    $payload = [
        'name' => 'Nasi Goreng',
        'price' => 15000,
        'category' => Menu::CATEGORY_MAKANAN,
    ];

    $this->actingAs($owner)
        ->post(route('menus.store'), $payload)
        ->assertStatus(303)
        ->assertRedirect(route('menus.index'));

    $this->assertDatabaseHas('menus', [
        'name' => 'Nasi Goreng',
        'deleted_at' => null,
    ]);
});

it('trim nama menu sebelum menyimpan', function () {
    $owner = User::factory()->owner()->create();

    $payload = [
        'name' => '  Es Kopi   ',
        'price' => 12000,
        'category' => Menu::CATEGORY_MINUMAN,
    ];

    $this->actingAs($owner)
        ->post(route('menus.store'), $payload)
        ->assertStatus(303)
        ->assertRedirect(route('menus.index'));

    $this->assertDatabaseHas('menus', [
        'name' => 'Es Kopi',
    ]);
});
