<?php

use App\Models\Akun;
use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('membuat tabel inti tanpa tabel framework yang tidak dipakai', function () {
    expect(Schema::hasTable('akun'))->toBeTrue()
        ->and(Schema::hasTable('menu'))->toBeTrue()
        ->and(Schema::hasTable('transaksi'))->toBeTrue()
        ->and(Schema::hasTable('detailtransaksi'))->toBeTrue()
        ->and(Schema::hasTable('cache'))->toBeTrue()
        ->and(Schema::hasTable('cache_locks'))->toBeTrue()
        ->and(Schema::hasTable('users'))->toBeFalse()
        ->and(Schema::hasTable('menus'))->toBeFalse()
        ->and(Schema::hasTable('transactions'))->toBeFalse()
        ->and(Schema::hasTable('transaction_items'))->toBeFalse()
        ->and(Schema::hasTable('payment_status_histories'))->toBeFalse()
        ->and(Schema::hasTable('sessions'))->toBeFalse()
        ->and(Schema::hasTable('password_reset_tokens'))->toBeFalse()
        ->and(Schema::hasTable('jobs'))->toBeFalse()
        ->and(Schema::hasTable('job_batches'))->toBeFalse()
        ->and(Schema::hasTable('failed_jobs'))->toBeFalse();
});

it('menolak peran akun di luar Owner dan Pegawai', function () {
    expect(fn () => DB::table('akun')->insert([
        'username' => 'admin',
        'password' => 'rahasia',
        'peran' => 'admin',
    ]))->toThrow(QueryException::class);
});

it('menolak harga menu nol atau negatif', function (int $harga) {
    expect(fn () => DB::table('menu')->insert([
        'nama' => 'Menu Uji',
        'harga' => $harga,
        'kategori' => Menu::KATEGORI_MAKANAN,
    ]))->toThrow(QueryException::class);
})->with([0, -1]);

it('menolak kategori menu di luar Makanan dan Minuman', function () {
    expect(fn () => DB::table('menu')->insert([
        'nama' => 'Menu Uji',
        'harga' => 15000,
        'kategori' => 'Lainnya',
    ]))->toThrow(QueryException::class);
});

it('menolak nama menu aktif yang duplikat', function () {
    Menu::factory()->create(['nama' => 'Nasi Goreng']);

    expect(fn () => Menu::factory()->create(['nama' => 'Nasi Goreng']))
        ->toThrow(QueryException::class);
});

it('mengizinkan nama menu dipakai lagi setelah soft delete', function () {
    $menu = Menu::factory()->create(['nama' => 'Nasi Goreng']);
    $menu->delete();

    $replacement = Menu::factory()->create(['nama' => 'Nasi Goreng']);

    expect($replacement->exists)->toBeTrue()
        ->and(Menu::withTrashed()->where('nama', 'Nasi Goreng')->count())->toBe(2);
});

it('menolak nomor meja nol atau negatif', function (int $noMeja) {
    $akun = Akun::factory()->pegawai()->create();

    expect(fn () => Transaksi::factory()->create([
        'noMeja' => $noMeja,
        'idAkun' => $akun->idAkun,
    ]))->toThrow(QueryException::class);
})->with([0, -1]);

it('menolak status pembayaran di luar Belum Lunas dan Lunas', function () {
    $akun = Akun::factory()->pegawai()->create();

    expect(fn () => Transaksi::factory()->create([
        'statusPembayaran' => 'Batal',
        'idAkun' => $akun->idAkun,
    ]))->toThrow(QueryException::class);
});

it('menerima status pembayaran Belum Lunas dan Lunas', function (string $status) {
    $akun = Akun::factory()->pegawai()->create();

    $transaksi = Transaksi::factory()->create([
        'statusPembayaran' => $status,
        'idAkun' => $akun->idAkun,
    ]);

    $this->assertDatabaseHas('transaksi', [
        'idTransaksi' => $transaksi->idTransaksi,
        'statusPembayaran' => $status,
    ]);
})->with([Transaksi::STATUS_BELUM_LUNAS, Transaksi::STATUS_LUNAS]);

it('menolak jumlah item nol atau negatif', function (int $jumlah) {
    $menu = Menu::factory()->create(['harga' => 15000]);
    $transaksi = Transaksi::factory()->create();

    expect(fn () => DetailTransaksi::factory()->forMenu($menu, $jumlah)->create([
        'idTransaksi' => $transaksi->idTransaksi,
    ]))->toThrow(QueryException::class);
})->with([0, -1]);

it('menolak subtotal yang tidak sama dengan harga satuan kali jumlah', function () {
    $menu = Menu::factory()->create(['harga' => 15000]);
    $transaksi = Transaksi::factory()->create();

    expect(fn () => DetailTransaksi::factory()->forMenu($menu, 2)->create([
        'idTransaksi' => $transaksi->idTransaksi,
        'subtotal' => 1,
    ]))->toThrow(QueryException::class);
});

it('menolak penghapusan permanen menu yang dipakai transaksi', function () {
    $menu = Menu::factory()->create();
    $transaksi = Transaksi::factory()->create();
    DetailTransaksi::factory()->forMenu($menu)->create([
        'idTransaksi' => $transaksi->idTransaksi,
    ]);

    expect(fn () => $menu->forceDelete())->toThrow(QueryException::class);
});

it('menghapus item saat transaksi dihapus', function () {
    $menu = Menu::factory()->create();
    $transaksi = Transaksi::factory()->create();
    $detail = DetailTransaksi::factory()->forMenu($menu)->create([
        'idTransaksi' => $transaksi->idTransaksi,
    ]);

    $transaksi->delete();

    expect(DetailTransaksi::find($detail->idDetail))->toBeNull();
});

it('menolak penghapusan akun yang membuat transaksi', function () {
    $akun = Akun::factory()->pegawai()->create();
    Transaksi::factory()->create(['idAkun' => $akun->idAkun]);

    expect(fn () => $akun->delete())->toThrow(QueryException::class);
});

it('menghasilkan kode transaksi berbeda dengan format TRX dan digit', function () {
    $first = DB::selectOne(
        "SELECT 'TRX' || LPAD(nextval('transaction_code_seq')::text, 3, '0') AS code"
    )->code;
    $second = DB::selectOne(
        "SELECT 'TRX' || LPAD(nextval('transaction_code_seq')::text, 3, '0') AS code"
    )->code;

    expect($first)->not->toBe($second)
        ->and($first)->toMatch('/^TRX\d+$/')
        ->and($second)->toMatch('/^TRX\d+$/');
});

it('menolak kode transaksi duplikat', function () {
    $akun = Akun::factory()->pegawai()->create();
    Transaksi::factory()->create([
        'idTransaksi' => 'TRXDUP',
        'idAkun' => $akun->idAkun,
    ]);

    expect(fn () => Transaksi::factory()->create([
        'idTransaksi' => 'TRXDUP',
        'idAkun' => $akun->idAkun,
    ]))->toThrow(QueryException::class);
});

it('tetap menghasilkan kode unik setelah urutan melewati 999', function () {
    $original = DB::selectOne('SELECT last_value, is_called FROM transaction_code_seq');
    $wasCalled = in_array($original->is_called, [true, 't', '1'], true);

    DB::statement("SELECT setval('transaction_code_seq', 999, false)");

    try {
        $first = Transaksi::factory()->create();
        $second = Transaksi::factory()->create();

        expect($first->idTransaksi)->toBe('TRX999')
            ->and($second->idTransaksi)->toBe('TRX1000');
    } finally {
        DB::statement(sprintf(
            "SELECT setval('transaction_code_seq', %d, %s)",
            (int) $original->last_value,
            $wasCalled ? 'true' : 'false',
        ));
    }
});

it('membuat akun owner dan pegawai dengan peran yang benar', function () {
    $this->seed();

    expect(Akun::where('username', 'owner')->value('peran'))->toBe(Akun::PERAN_OWNER)
        ->and(Akun::where('username', 'pegawai')->value('peran'))->toBe(Akun::PERAN_PEGAWAI);
});

it('membuat daftar menu contoh dari foto menu', function () {
    $this->seed();

    expect(Menu::count())->toBe(63);

    $this->assertDatabaseHas('menu', [
        'nama' => 'Ayam Penyet',
        'harga' => '15000.00',
        'kategori' => Menu::KATEGORI_MAKANAN,
    ]);
    $this->assertDatabaseHas('menu', [
        'nama' => 'Kopi Gula Aren',
        'harga' => '18000.00',
        'kategori' => Menu::KATEGORI_MINUMAN,
    ]);
    $this->assertDatabaseHas('menu', [
        'nama' => 'Juice Jeruk',
        'harga' => '10000.00',
        'kategori' => Menu::KATEGORI_MINUMAN,
    ]);
});

it('tidak menggandakan data saat seeder dijalankan ulang', function () {
    $this->seed();
    $this->seed();

    expect(Akun::count())->toBe(2)
        ->and(Menu::count())->toBe(63);
});

it('memulihkan menu contoh yang sudah dihapus saat seeder dijalankan ulang', function () {
    $this->seed();

    Menu::where('nama', 'Ayam Penyet')->firstOrFail()->delete();

    $this->seed();

    expect(Menu::where('nama', 'Ayam Penyet')->count())->toBe(1)
        ->and(Menu::withTrashed()->where('nama', 'Ayam Penyet')->count())->toBe(1);
});

it('membuat kode transaksi otomatis saat transaksi disimpan', function () {
    $transaksi = Transaksi::factory()->create();

    expect($transaksi->idTransaksi)->toMatch('/^TRX\d+$/');
});

it('tidak memakai sequence saat transaksi hanya dibuat di memori', function () {
    $before = DB::selectOne('SELECT last_value, is_called FROM transaction_code_seq');

    $transaksi = Transaksi::factory()->make();

    $after = DB::selectOne('SELECT last_value, is_called FROM transaction_code_seq');

    expect($transaksi->idTransaksi)->toBeNull()
        ->and($after->last_value)->toBe($before->last_value)
        ->and($after->is_called)->toBe($before->is_called);
});
