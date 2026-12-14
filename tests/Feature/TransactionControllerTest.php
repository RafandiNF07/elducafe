<?php

use App\Models\Akun;
use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('menampilkan riwayat transaksi untuk owner dan pegawai', function (string $role) {
    $user = Akun::factory()->{$role}()->create();
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['nama' => 'Nasi Goreng', 'harga' => 15000]);
    $transaksi = Transaksi::factory()->create([
        'idTransaksi' => 'TRX001',
        'noMeja' => 8,
        'totalHarga' => 40000,
        'idAkun' => $pegawai->idAkun,
    ]);
    DetailTransaksi::factory()->forMenu($menu, 2)->create(['idTransaksi' => $transaksi->idTransaksi]);

    $this->actingAs($user)
        ->get(route('transactions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Transactions')
            ->has('transactions.data', 1)
            ->where('transactions.data.0.code', 'TRX001')
            ->where('transactions.data.0.table_number', 8)
            ->where('transactions.data.0.total_amount', '40000.00')
            ->where('transactions.data.0.items.0.menu_name', 'Nasi Goreng')
            ->where('selected', null)
        );
})->with(['owner', 'pegawai']);

it('menampilkan detail transaksi saat dipilih', function (string $role) {
    $user = Akun::factory()->{$role}()->create();
    $menu = Menu::factory()->create(['nama' => 'Es Teh', 'harga' => 5000]);
    $transaksi = Transaksi::factory()->create([
        'idTransaksi' => 'TRX002',
        'noMeja' => 5,
        'totalHarga' => 25000,
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
    ]);
    DetailTransaksi::factory()->forMenu($menu, 5)->create(['idTransaksi' => $transaksi->idTransaksi]);

    $this->actingAs($user)
        ->get(route('transactions.show', $transaksi))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Transactions')
            ->where('selected.id', 'TRX002')
            ->where('selected.code', 'TRX002')
            ->where('selected.payment_status', Transaksi::STATUS_BELUM_LUNAS)
            ->where('selected.items.0.menu_name', 'Es Teh')
            ->where('selected.items.0.quantity', 5)
            ->where('selected.items.0.subtotal', '25000.00')
        );
})->with(['owner', 'pegawai']);

it('menampilkan empty state bila belum ada riwayat transaksi', function () {
    $pegawai = Akun::factory()->pegawai()->create();

    $this->actingAs($pegawai)
        ->get(route('transactions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Transactions')
            ->has('transactions.data', 0)
            ->where('transactions.total', 0)
        );
});

it('memfilter riwayat berdasarkan tanggal', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $today = now('Asia/Jakarta')->toDateString();
    $yesterday = now('Asia/Jakarta')->subDay()->toDateString();

    Transaksi::factory()->create(['idTransaksi' => 'TRXHARIINI', 'tanggal' => $today]);
    Transaksi::factory()->create(['idTransaksi' => 'TRXKEMARIN', 'tanggal' => $yesterday]);

    $this->actingAs($pegawai)
        ->get(route('transactions.index', ['date' => $today]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filterDate', $today)
            ->has('transactions.data', 1)
            ->where('transactions.data.0.code', 'TRXHARIINI')
        );
});

it('mengabaikan filter tanggal yang tidak valid', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    Transaksi::factory()->create(['tanggal' => now('Asia/Jakarta')]);

    $this->actingAs($pegawai)
        ->get(route('transactions.index', ['date' => 'bukan-tanggal']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filterDate', null)
            ->has('transactions.data', 1)
        );
});

it('mengurutkan riwayat dari tanggal terbaru', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $today = now('Asia/Jakarta');
    $yesterday = now('Asia/Jakarta')->subDay();

    Transaksi::factory()->create(['idTransaksi' => 'TRXLAMA', 'tanggal' => $yesterday]);
    Transaksi::factory()->create(['idTransaksi' => 'TRXBARU', 'tanggal' => $today]);

    $this->actingAs($pegawai)
        ->get(route('transactions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('transactions.data.0.code', 'TRXBARU')
            ->where('transactions.data.1.code', 'TRXLAMA')
        );
});

it('membatasi riwayat menjadi dua puluh baris per halaman', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    Transaksi::factory()->count(21)->create([
        'tanggal' => now('Asia/Jakarta'),
    ]);

    $this->actingAs($pegawai)
        ->get(route('transactions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions.data', 20)
            ->where('transactions.total', 21)
            ->where('transactions.last_page', 2)
        );
});

it('memakai status pembayaran terbaru pada riwayat', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create([
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
    ]);

    $transaksi->update(['statusPembayaran' => Transaksi::STATUS_LUNAS]);

    $this->actingAs($pegawai)
        ->get(route('transactions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('transactions.data.0.payment_status', Transaksi::STATUS_LUNAS)
        );

    $this->actingAs($pegawai)
        ->get(route('transactions.show', $transaksi))
        ->assertInertia(fn (Assert $page) => $page
            ->where('selected.payment_status', Transaksi::STATUS_LUNAS)
        );
});

it('tidak mengubah data saat riwayat hanya dibuka', function () {
    $owner = Akun::factory()->owner()->create();
    $transaksi = Transaksi::factory()->create([
        'noMeja' => 5,
        'totalHarga' => 40000,
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
    ]);
    $detail = DetailTransaksi::factory()->forMenu(
        Menu::factory()->create(['harga' => 15000]),
        2,
    )->create(['idTransaksi' => $transaksi->idTransaksi]);

    $snapshot = [
        'transaction' => $transaksi->fresh()->toArray(),
        'item' => $detail->fresh()->toArray(),
    ];

    $this->actingAs($owner)->get(route('transactions.show', $transaksi))->assertOk();

    expect($transaksi->fresh()->toArray())->toBe($snapshot['transaction'])
        ->and($detail->fresh()->toArray())->toBe($snapshot['item']);
});

it('menampilkan 404 saat transaksi riwayat tidak ditemukan', function () {
    $owner = Akun::factory()->owner()->create();

    $this->actingAs($owner)->get(route('transactions.show', 99999))->assertNotFound();
});

it('menolak akses riwayat tanpa login', function () {
    $transaksi = Transaksi::factory()->create();

    $this->get(route('transactions.index'))->assertRedirect(route('login'));
    $this->get(route('transactions.show', $transaksi))->assertRedirect(route('login'));
});

it('menampilkan pesan saat riwayat gagal diambil', function () {
    $pegawai = Akun::factory()->pegawai()->create();

    // Savepoint agar kegagalan query tidak membatalkan transaksi RefreshDatabase.
    DB::beginTransaction();
    DB::statement('ALTER TABLE transaksi RENAME TO transaksi_riwayat_backup');

    try {
        $this->actingAs($pegawai)
            ->get(route('transactions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Transactions')
                ->where('transactions', null)
                ->where('loadError', 'Riwayat transaksi tidak dapat ditampilkan untuk sementara waktu…')
            );
    } finally {
        DB::rollBack();
    }
});
