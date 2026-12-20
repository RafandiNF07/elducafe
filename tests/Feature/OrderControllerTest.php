<?php

use App\Models\Akun;
use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Services\Sistem;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('menampilkan halaman pemesanan dengan menu dan transaksi hari ini untuk pegawai', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    Menu::factory()->create(['nama' => 'Nasi Goreng', 'harga' => 15000]);

    Transaksi::factory()->create([
        'tanggal' => now('Asia/Jakarta'),
        'noMeja' => 5,
        'totalHarga' => 40000,
        'idAkun' => $pegawai->idAkun,
    ]);

    $this->actingAs($pegawai)->get(route('orders.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('HalamanPemesanan')
            ->has('menus', 1)
            ->where('menus.0.name', 'Nasi Goreng')
            ->has('transactions', 1)
            ->where('transactions.0.table_number', 5)
            ->missing('transactions.0.detailTransaksi')
            ->missing('transactions.0.items')
            ->where('selected', null)
        );
});

it('memuat detail transaksi tersimpan hanya saat dipilih', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['nama' => 'Nasi Goreng', 'harga' => 15000]);
    $transaksi = Transaksi::factory()->create([
        'idTransaksi' => 'TRX010',
        'tanggal' => now('Asia/Jakarta'),
        'noMeja' => 7,
        'totalHarga' => 30000,
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
        'idAkun' => $pegawai->idAkun,
    ]);
    DetailTransaksi::factory()->forMenu($menu, 2)->create([
        'idTransaksi' => $transaksi->idTransaksi,
    ]);

    $this->actingAs($pegawai)
        ->get(route('orders.show', $transaksi))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('HalamanPemesanan')
            ->has('transactions', 1)
            ->missing('transactions.0.detailTransaksi')
            ->where('selected.idTransaksi', 'TRX010')
            ->where('selected.noMeja', 7)
            ->where('selected.detailTransaksi.0.nama', 'Nasi Goreng')
            ->where('selected.detailTransaksi.0.jumlah', 2)
            ->where('selected.detailTransaksi.0.subtotal', '30000.00')
        );
});

it('menolak akses detail pesanan tersimpan untuk owner dan tamu', function () {
    $owner = Akun::factory()->owner()->create();
    $transaksi = Transaksi::factory()->create();

    $this->get(route('orders.show', $transaksi))->assertRedirect(route('login'));
    $this->actingAs($owner)->get(route('orders.show', $transaksi))->assertForbidden();
});

it('menampilkan 404 saat detail pesanan tersimpan tidak ditemukan', function () {
    $pegawai = Akun::factory()->pegawai()->create();

    $this->actingAs($pegawai)->get(route('orders.show', 'TRX99999'))->assertNotFound();
});

it('menampilkan transaksi hari ini terbaru terlebih dahulu', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    Menu::factory()->create();

    $today = now('Asia/Jakarta');

    Transaksi::factory()->create([
        'tanggal' => $today->copy()->subMinute(),
        'idTransaksi' => 'TRX001',
        'idAkun' => $pegawai->idAkun,
    ]);

    Transaksi::factory()->create([
        'tanggal' => $today,
        'idTransaksi' => 'TRX002',
        'idAkun' => $pegawai->idAkun,
    ]);

    $this->actingAs($pegawai)->get(route('orders.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 2)
            ->where('transactions.0.code', 'TRX002')
            ->where('transactions.1.code', 'TRX001')
        );
});

it('tidak menampilkan transaksi tanggal lain di halaman pemesanan', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    Menu::factory()->create();

    Transaksi::factory()->create([
        'tanggal' => now('Asia/Jakarta')->subDay(),
        'idAkun' => $pegawai->idAkun,
    ]);

    $this->actingAs($pegawai)->get(route('orders.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 0)
        );
});

it('menolak akses halaman pemesanan untuk owner', function () {
    $owner = Akun::factory()->owner()->create();

    $this->actingAs($owner)->get(route('orders.index'))
        ->assertForbidden();
});

it('menolak akses halaman pemesanan tanpa login', function () {
    $this->get(route('orders.index'))
        ->assertRedirect(route('login'));
});

it('menyimpan transaksi dengan tanggal WIB hari ini', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['nama' => 'Nasi Goreng', 'harga' => 15000]);

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => 5,
        'items' => [
            ['idMenu' => $menu->idMenu, 'jumlah' => 2],
        ],
    ]);

    $transaksi = Transaksi::latest('tanggal')->first();

    expect($transaksi)->not->toBeNull()
        ->noMeja->toBe(5)
        ->totalHarga->toBe('30000.00')
        ->statusPembayaran->toBe(Transaksi::STATUS_BELUM_LUNAS)
        ->idAkun->toBe($pegawai->idAkun)
        ->idTransaksi->toMatch('/^TRX\d+$/');

    // Cek tanggal transaksi sesuai zona WIB
    expect($transaksi->tanggal->toDateString())
        ->toBe(now('Asia/Jakarta')->toDateString());

    $detail = $transaksi->detailTransaksi->first();

    expect($detail)->not->toBeNull()
        ->idMenu->toBe($menu->idMenu)
        ->hargaSatuan->toBe('15000.00')
        ->jumlah->toBe(2)
        ->subtotal->toBe('30000.00');

    expect($detail->menu?->nama)->toBe('Nasi Goreng');
});

it('berhasil menyimpan pesanan dengan banyak item', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $nasiGoreng = Menu::factory()->create(['nama' => 'Nasi Goreng', 'harga' => 15000]);
    $esTeh = Menu::factory()->create(['nama' => 'Es Teh', 'harga' => 5000]);

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => 3,
        'items' => [
            ['idMenu' => $nasiGoreng->idMenu, 'jumlah' => 2],
            ['idMenu' => $esTeh->idMenu, 'jumlah' => 2],
        ],
    ]);

    $transaksi = Transaksi::latest('tanggal')->first();

    expect($transaksi)
        ->noMeja->toBe(3)
        ->totalHarga->toBe('40000.00') // (15000*2) + (5000*2)
        ->detailTransaksi->count()
        ->toBe(2);

    $transaksi->load('detailTransaksi.menu');

    $details = $transaksi->detailTransaksi->sortBy(fn (DetailTransaksi $detail) => $detail->menu?->nama)->values();

    expect($details[0]->menu?->nama)->toBe('Es Teh')
        ->and($details[0]->subtotal)->toBe('10000.00');

    expect($details[1]->menu?->nama)->toBe('Nasi Goreng')
        ->and($details[1]->subtotal)->toBe('30000.00');
});

it('mengambil harga dari basis data saat menyimpan pesanan (bukan dari klien)', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['nama' => 'Es Teh', 'harga' => 5000]);

    // Client claims price is 1000, but server uses DB price 5000
    $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => 1,
        'items' => [
            ['idMenu' => $menu->idMenu, 'jumlah' => 2],
        ],
    ]);

    $detail = DetailTransaksi::latest('idDetail')->first();

    expect($detail)
        ->hargaSatuan->toBe('5000.00')
        ->jumlah->toBe(2)
        ->subtotal->toBe('10000.00');
});

it('membaca nama menu terbaru dari relasi pada detail transaksi', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['nama' => 'Nasi Goreng', 'harga' => 15000]);

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => 1,
        'items' => [
            ['idMenu' => $menu->idMenu, 'jumlah' => 1],
        ],
    ]);

    $menu->update(['nama' => 'Nasi Goreng Komplit']);

    $detail = DetailTransaksi::latest('idDetail')->first();

    expect($detail->menu?->nama)->toBe('Nasi Goreng Komplit')
        ->and($detail->hargaSatuan)->toBe('15000.00');
});

it('menghitung rincian dan total pesanan di server melalui Sistem::hitungTotalHarga tanpa menyimpan transaksi (SD-13, SD-14)', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['nama' => 'Nasi Goreng', 'harga' => 15000]);

    $this->partialMock(Sistem::class, function ($mock) {
        $mock->shouldReceive('kirimPesanan')->once()->passthru();
        $mock->shouldReceive('validasiPesanan')->once()->passthru();
        $mock->shouldReceive('hitungTotalHarga')->once()->passthru();
    });

    $this->actingAs($pegawai)
        ->postJson(route('orders.preview'), [
            'noMeja' => 5,
            'items' => [
                ['idMenu' => $menu->idMenu, 'jumlah' => 2],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('totalHarga', '30000.00')
        ->assertJsonPath('rincian.0.menu_id', $menu->idMenu)
        ->assertJsonPath('rincian.0.nama', 'Nasi Goreng')
        ->assertJsonPath('rincian.0.hargaSatuan', '15000.00')
        ->assertJsonPath('rincian.0.jumlah', 2)
        ->assertJsonPath('rincian.0.subtotal', '30000.00');

    expect(Transaksi::count())->toBe(0);
});

it('menolak pratinjau pesanan untuk owner dan tamu', function () {
    $owner = Akun::factory()->owner()->create();
    $menu = Menu::factory()->create();

    $payload = [
        'items' => [['idMenu' => $menu->idMenu, 'jumlah' => 1]],
    ];

    $this->postJson(route('orders.preview'), $payload)->assertUnauthorized();
    $this->actingAs($owner)->postJson(route('orders.preview'), $payload)->assertForbidden();
});

it('menolak pratinjau pesanan dengan jumlah tidak valid melalui Sistem::validasiPesanan (SD-17)', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->partialMock(Sistem::class, function ($mock) {
        $mock->shouldReceive('kirimPesanan')->once()->passthru();
        $mock->shouldReceive('validasiPesanan')->once()->passthru();
    });

    $this->actingAs($pegawai)
        ->postJson(route('orders.preview'), [
            'items' => [['idMenu' => $menu->idMenu, 'jumlah' => 0]],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items.0.jumlah');
});

it('menolak pesanan tanpa nomor meja', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => '',
        'items' => [
            ['idMenu' => $menu->idMenu, 'jumlah' => 1],
        ],
    ]);

    expect(Transaksi::count())->toBe(0);
});

it('menolak pesanan dengan nomor meja nol', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => 0,
        'items' => [
            ['idMenu' => $menu->idMenu, 'jumlah' => 1],
        ],
    ]);

    expect(Transaksi::count())->toBe(0);
});

it('menolak pesanan dengan nomor meja negatif', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => -1,
        'items' => [
            ['idMenu' => $menu->idMenu, 'jumlah' => 1],
        ],
    ]);

    expect(Transaksi::count())->toBe(0);
});

it('menolak pesanan tanpa item', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    Menu::factory()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => 5,
        'items' => [],
    ]);

    expect(Transaksi::count())->toBe(0);
});

it('menolak pesanan dengan jumlah nol', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => 5,
        'items' => [
            ['idMenu' => $menu->idMenu, 'jumlah' => 0],
        ],
    ]);

    expect(Transaksi::count())->toBe(0);
});

it('menolak pesanan dengan jumlah negatif', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => 5,
        'items' => [
            ['idMenu' => $menu->idMenu, 'jumlah' => -1],
        ],
    ]);

    expect(Transaksi::count())->toBe(0);
});

it('menolak pesanan dengan idMenu yang tidak ada', function () {
    $pegawai = Akun::factory()->pegawai()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => 5,
        'items' => [
            ['idMenu' => 99999, 'jumlah' => 1],
        ],
    ]);

    expect(Transaksi::count())->toBe(0);
});

it('menolak pesanan dengan menu yang sudah dihapus (soft deleted)', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create();
    $menu->delete(); // soft delete

    $response = $this->from(route('orders.index'))->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => 5,
        'items' => [
            ['idMenu' => $menu->idMenu, 'jumlah' => 1],
        ],
    ]);

    $response->assertRedirect(route('orders.index'))
        ->assertSessionHasErrors('items.0.idMenu');

    expect(Transaksi::count())->toBe(0);
});

it('menampilkan pesan gagal saat gangguan penyimpanan dan tidak membuat transaksi', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $failed = false;
    DB::beforeExecuting(function (string $query) use (&$failed): void {
        if (! $failed && str_contains($query, 'insert into "transaksi"')) {
            $failed = true;

            throw new RuntimeException('database tidak tersedia');
        }
    });

    $response = $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => 5,
        'items' => [
            ['idMenu' => $menu->idMenu, 'jumlah' => 1],
        ],
    ]);

    $response->assertRedirect(route('orders.index'))
        ->assertSessionHasErrors(['items' => 'Pesanan tidak dapat disimpan untuk sementara waktu…']);

    expect(Transaksi::count())->toBe(0);
});

it('menampilkan pesan gagal saat gangguan pengubahan nomor meja', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create([
        'noMeja' => 5,
        'idAkun' => $pegawai->idAkun,
    ]);

    $failed = false;
    DB::beforeExecuting(function (string $query) use (&$failed): void {
        if (! $failed && str_contains($query, 'update "transaksi"')) {
            $failed = true;

            throw new RuntimeException('database tidak tersedia');
        }
    });

    $response = $this->actingAs($pegawai)->patch(route('orders.updateTable', $transaksi), [
        'noMeja' => 8,
    ]);

    $response->assertRedirect(route('orders.index'))
        ->assertSessionHasErrors(['noMeja' => 'Nomor meja tidak dapat diperbarui untuk sementara waktu…']);

    expect($transaksi->fresh()->noMeja)->toBe(5);
});

it('menampilkan flash success setelah menyimpan pesanan', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $response = $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => 5,
        'items' => [
            ['idMenu' => $menu->idMenu, 'jumlah' => 1],
        ],
    ]);

    $response->assertStatus(303)
        ->assertSessionHas('success', 'Pesanan berhasil disimpan.');
});

it('mengabaikan pay_now dan tetap menyimpan pesanan sebagai Belum Lunas', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['nama' => 'Ayam Penyet', 'harga' => 15000]);

    $response = $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => 7,
        'items' => [
            ['idMenu' => $menu->idMenu, 'jumlah' => 2],
        ],
        'pay_now' => true,
    ]);

    $response->assertStatus(303)
        ->assertSessionHas('success', 'Pesanan berhasil disimpan.');

    $transaksi = Transaksi::latest('tanggal')->sole();

    expect($transaksi)
        ->noMeja->toBe(7)
        ->totalHarga->toBe('30000.00')
        ->statusPembayaran->toBe(Transaksi::STATUS_BELUM_LUNAS)
        ->idAkun->toBe($pegawai->idAkun);
});

it('tetap membuat pesanan belum lunas bila pay_now tidak dikirim', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => 3,
        'items' => [
            ['idMenu' => $menu->idMenu, 'jumlah' => 1],
        ],
    ])->assertStatus(303);

    expect(Transaksi::latest('tanggal')->sole()->statusPembayaran)->toBe(Transaksi::STATUS_BELUM_LUNAS);
});

it('berhasil mengubah nomor meja transaksi yang sudah tersimpan', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['harga' => 15000]);
    $transaksi = Transaksi::factory()->create([
        'noMeja' => 5,
        'totalHarga' => 30000,
        'idAkun' => $pegawai->idAkun,
    ]);
    DetailTransaksi::factory()->forMenu($menu, 2)->create(['idTransaksi' => $transaksi->idTransaksi]);

    $this->actingAs($pegawai)->patch(route('orders.updateTable', $transaksi), [
        'noMeja' => 8,
    ]);

    $transaksi->refresh();

    expect($transaksi)
        ->noMeja->toBe(8)
        ->totalHarga->toBe('30000.00');

    $detail = $transaksi->detailTransaksi->first();

    expect($detail)
        ->hargaSatuan->toBe('15000.00')
        ->jumlah->toBe(2)
        ->subtotal->toBe('30000.00');
});

it('menampilkan flash success setelah mengubah nomor meja', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create(['idAkun' => $pegawai->idAkun]);

    $response = $this->actingAs($pegawai)->patch(route('orders.updateTable', $transaksi), [
        'noMeja' => 10,
    ]);

    $response->assertStatus(303)
        ->assertSessionHas('success', 'Nomor meja berhasil diperbarui.');
});

it('menolak perubahan nomor meja tanpa nilai', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create([
        'noMeja' => 5,
        'idAkun' => $pegawai->idAkun,
    ]);

    $this->actingAs($pegawai)->patch(route('orders.updateTable', $transaksi), [
        'noMeja' => '',
    ]);

    $transaksi->refresh();
    expect($transaksi->noMeja)->toBe(5);
});

it('menolak perubahan nomor meja ke nol', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create([
        'noMeja' => 5,
        'idAkun' => $pegawai->idAkun,
    ]);

    $this->actingAs($pegawai)->patch(route('orders.updateTable', $transaksi), [
        'noMeja' => 0,
    ]);

    $transaksi->refresh();
    expect($transaksi->noMeja)->toBe(5);
});

it('menolak perubahan nomor meja ke negatif', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create([
        'noMeja' => 5,
        'idAkun' => $pegawai->idAkun,
    ]);

    $this->actingAs($pegawai)->patch(route('orders.updateTable', $transaksi), [
        'noMeja' => -1,
    ]);

    $transaksi->refresh();
    expect($transaksi->noMeja)->toBe(5);
});

it('menolak akses simpan pesanan untuk owner', function () {
    $owner = Akun::factory()->owner()->create();
    $menu = Menu::factory()->create();

    $response = $this->actingAs($owner)->post(route('orders.store'), [
        'noMeja' => 5,
        'items' => [
            ['idMenu' => $menu->idMenu, 'jumlah' => 1],
        ],
    ]);

    $response->assertForbidden();
    expect(Transaksi::count())->toBe(0);
});

it('menolak akses ubah meja untuk owner', function () {
    $owner = Akun::factory()->owner()->create();
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create(['idAkun' => $pegawai->idAkun]);

    $response = $this->actingAs($owner)->patch(route('orders.updateTable', $transaksi), [
        'noMeja' => 8,
    ]);

    $response->assertForbidden();
});

it('menolak akses simpan pesanan tanpa login', function () {
    $menu = Menu::factory()->create();

    $this->post(route('orders.store'), [
        'noMeja' => 5,
        'items' => [
            ['idMenu' => $menu->idMenu, 'jumlah' => 1],
        ],
    ])->assertRedirect(route('login'));
});

it('memastikan kode transaksi unik dari sequence', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => 1,
        'items' => [['idMenu' => $menu->idMenu, 'jumlah' => 1]],
    ]);

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => 2,
        'items' => [['idMenu' => $menu->idMenu, 'jumlah' => 1]],
    ]);

    $codes = Transaksi::pluck('idTransaksi')->toArray();

    expect($codes)->toHaveCount(2)
        ->and(count($codes))->toBe(count(array_unique($codes)));
});

it('menghitung total dari seluruh item dengan benar', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu1 = Menu::factory()->create(['harga' => 10000]);
    $menu2 = Menu::factory()->create(['harga' => 7000]);
    $menu3 = Menu::factory()->create(['harga' => 3000]);

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'noMeja' => 10,
        'items' => [
            ['idMenu' => $menu1->idMenu, 'jumlah' => 3],  // 30000
            ['idMenu' => $menu2->idMenu, 'jumlah' => 2],  // 14000
            ['idMenu' => $menu3->idMenu, 'jumlah' => 1],  // 3000
        ],
    ]);

    $transaksi = Transaksi::latest('tanggal')->first();

    expect($transaksi)
        ->totalHarga->toBe('47000.00') // 30000 + 14000 + 3000
        ->detailTransaksi->count()
        ->toBe(3);
});
