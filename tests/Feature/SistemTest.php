<?php

use App\Exceptions\LoginGangguanException;
use App\Exceptions\RekapDataException;
use App\Exceptions\RekapPerhitunganException;
use App\Exceptions\TransaksiTidakDitemukanException;
use App\Models\Akun;
use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Services\Sistem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

it('login mengidentifikasi peran akun yang berhasil masuk', function () {
    $akun = Akun::factory()->owner()->create([
        'username' => 'owner',
        'password' => 'rahasia',
    ]);

    $hasil = app(Sistem::class)->login('owner', 'rahasia');

    expect($hasil?->idAkun)->toBe($akun->idAkun)
        ->and($hasil?->peran)->toBe(Akun::PERAN_OWNER);

    $this->assertAuthenticatedAs($akun);
});

it('login menolak data yang kosong atau tidak sesuai', function () {
    Akun::factory()->pegawai()->create([
        'username' => 'pegawai',
        'password' => 'rahasia',
    ]);

    $sistem = app(Sistem::class);

    expect($sistem->login('', ''))->toBeNull()
        ->and($sistem->login('pegawai', 'salah'))->toBeNull()
        ->and($sistem->login('tidak-ada', 'rahasia'))->toBeNull();
});

it('tambah menu memvalidasi data lalu menyimpan melalui Menu::simpanMenu', function () {
    $sistem = app(Sistem::class);

    expect(fn () => $sistem->tambahMenu('', '15000', Menu::KATEGORI_MAKANAN))
        ->toThrow(ValidationException::class)
        ->and($sistem->tambahMenu('Nasi Goreng', '15000', Menu::KATEGORI_MAKANAN))
        ->toBeTrue();

    $this->assertDatabaseHas('menu', [
        'nama' => 'Nasi Goreng',
        'kategori' => Menu::KATEGORI_MAKANAN,
    ]);
});

it('hapus menu memakai soft delete walau sudah dipakai transaksi', function () {
    $menu = Menu::factory()->usedInTransactions()->create();
    $sistem = app(Sistem::class);

    expect($sistem->hapusMenu($menu->idMenu))->toBeTrue()
        ->and(Menu::find($menu->idMenu))->toBeNull()
        ->and(Menu::withTrashed()->find($menu->idMenu))->not->toBeNull();
});

it('kirim pesanan hanya menghitung rincian tanpa menyimpan transaksi', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['harga' => 15000]);
    $this->actingAs($pegawai);

    $rincian = app(Sistem::class)->kirimPesanan([
        ['idMenu' => $menu->idMenu, 'jumlah' => 2],
    ], 5);

    expect($rincian['totalHarga'])->toBe('30000.00')
        ->and($rincian['items'])->toBe([
            ['menu_id' => $menu->idMenu, 'quantity' => 2],
        ])
        ->and(Transaksi::count())->toBe(0);
});

it('simpan pesanan menyimpan transaksi Belum Lunas beserta detail', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['harga' => 15000]);
    $this->actingAs($pegawai);

    $transaksi = app(Sistem::class)->simpanPesanan([
        ['idMenu' => $menu->idMenu, 'jumlah' => 2],
    ], 5);

    expect($transaksi->statusPembayaran)->toBe(Transaksi::STATUS_BELUM_LUNAS)
        ->and($transaksi->totalHarga)->toBe('30000.00')
        ->and($transaksi->detailTransaksi)->toHaveCount(1)
        ->and($transaksi->detailTransaksi->first()->subtotal)->toBe('30000.00');
});

it('rekap pendapatan memakai transaksi tanggal berjalan dan menghitung tiga nilai', function () {
    $akun = Akun::factory()->pegawai()->create();
    $hariIni = now('Asia/Jakarta')->toDateString();

    Transaksi::factory()->create([
        'tanggal' => now('Asia/Jakarta'),
        'totalHarga' => '40000.00',
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
        'idAkun' => $akun->idAkun,
    ]);
    Transaksi::factory()->create([
        'tanggal' => now('Asia/Jakarta'),
        'totalHarga' => '25000.00',
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
        'idAkun' => $akun->idAkun,
    ]);

    $rekap = app(Sistem::class)->ambilRekapPendapatan($hariIni);

    expect($rekap)
        ->date->toBe($hariIni)
        ->total_amount->toBe('65000.00')
        ->paid_amount->toBe('40000.00')
        ->unpaid_amount->toBe('25000.00')
        ->transaction_count->toBe(2);
});

it('rekap pendapatan menetapkan nilai nol bila tidak ada transaksi', function () {
    $rekap = app(Sistem::class)->ambilRekapPendapatan(now('Asia/Jakarta')->toDateString());

    expect($rekap)
        ->total_amount->toBe('0.00')
        ->paid_amount->toBe('0.00')
        ->unpaid_amount->toBe('0.00')
        ->transaction_count->toBe(0);
});

it('logout mengakhiri autentikasi dan sesi pengguna melalui Sistem', function () {
    $akun = Akun::factory()->pegawai()->create();
    $this->actingAs($akun)->withSession(['penanda' => 'aktif']);

    expect(app(Sistem::class)->logout($akun->idAkun))->toBeTrue();
    $this->assertGuest();
    expect(session()->get('penanda'))->toBeNull();
});

it('daftar transaksi tidak memuat relasi detail dan detail hanya dimuat saat dipilih', function () {
    $menu = Menu::factory()->create(['nama' => 'Mie Goreng', 'harga' => 18000]);
    $transaksi = Transaksi::factory()->create(['totalHarga' => '18000.00']);
    DetailTransaksi::factory()->forMenu($menu, 1)->create(['idTransaksi' => $transaksi->idTransaksi]);

    $sistem = app(Sistem::class);
    $daftar = $sistem->ambilDaftarTransaksi();
    $detail = $sistem->ambilDetailTransaksi($transaksi->idTransaksi);

    expect($daftar)->toHaveCount(1)
        ->and($daftar->first()->relationLoaded('detailTransaksi'))->toBeFalse()
        ->and($detail->relationLoaded('detailTransaksi'))->toBeTrue()
        ->and($detail->detailTransaksi)->toHaveCount(1)
        ->and($detail->detailTransaksi->first()->menu->nama)->toBe('Mie Goreng');
});

it('melempar RekapDataException saat pengambilan data rekap gagal', function () {
    $failed = false;
    DB::beforeExecuting(function (string $query) use (&$failed): void {
        if (! $failed && str_contains($query, 'from "transaksi"')) {
            $failed = true;

            throw new RuntimeException('database down');
        }
    });

    expect(fn () => app(Sistem::class)->ambilRekapPendapatan(now('Asia/Jakarta')->toDateString()))
        ->toThrow(RekapDataException::class);
});

it('melempar RekapPerhitunganException saat perhitungan atau status rekap tidak valid', function () {
    $akun = Akun::factory()->owner()->create();
    Transaksi::factory()->create([
        'tanggal' => now('Asia/Jakarta'),
        'totalHarga' => '25000.00',
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
        'idAkun' => $akun->idAkun,
    ]);

    $this->partialMock(Sistem::class, function ($mock) {
        $mock->shouldReceive('periksaStatusPembayaran')
            ->once()
            ->andReturn(false);
    });

    expect(fn () => app(Sistem::class)->ambilRekapPendapatan(now('Asia/Jakarta')->toDateString()))
        ->toThrow(RekapPerhitunganException::class);
});

it('menghitung total pendapatan menggunakan Sistem::hitungTotalPendapatan', function () {
    $transaksiA = Transaksi::factory()->make(['totalHarga' => '15000.50', 'statusPembayaran' => Transaksi::STATUS_LUNAS]);
    $transaksiB = Transaksi::factory()->make(['totalHarga' => '24999.50', 'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS]);

    expect(app(Sistem::class)->hitungTotalPendapatan([$transaksiA, $transaksiB]))
        ->toBe('40000.00');
});

it('rekap pendapatan memanggil periksaStatusPembayaran dan hitungTotalPendapatan tepat satu kali (SD-27)', function () {
    $akun = Akun::factory()->owner()->create();
    Transaksi::factory()->create([
        'tanggal' => now('Asia/Jakarta'),
        'totalHarga' => '40000.00',
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
        'idAkun' => $akun->idAkun,
    ]);

    $this->partialMock(Sistem::class, function ($mock) {
        $mock->shouldReceive('periksaStatusPembayaran')->once()->passthru();
        $mock->shouldReceive('hitungTotalPendapatan')->once()->passthru();
    });

    $rekap = app(Sistem::class)->ambilRekapPendapatan(now('Asia/Jakarta')->toDateString());

    expect($rekap['total_amount'])->toBe('40000.00')
        ->and($rekap['paid_amount'])->toBe('40000.00')
        ->and($rekap['unpaid_amount'])->toBe('0.00');
});

it('melempar LoginGangguanException saat pencarian akun gagal di Sistem::login (SD-05)', function () {
    $failed = false;
    DB::beforeExecuting(function (string $query) use (&$failed): void {
        if (! $failed && str_contains($query, 'from "akun"')) {
            $failed = true;

            throw new RuntimeException('database down');
        }
    });

    expect(fn () => app(Sistem::class)->login('owner', 'rahasia'))
        ->toThrow(LoginGangguanException::class);
});

it('mencari transaksi dan melempar TransaksiTidakDitemukanException bila tidak terdaftar (SD-22)', function () {
    $transaksi = Transaksi::factory()->create(['idTransaksi' => 'TRX012']);
    $sistem = app(Sistem::class);

    expect($sistem->cariTransaksi('trx012')->idTransaksi)->toBe($transaksi->idTransaksi);
    expect(fn () => $sistem->cariTransaksi('TRX999'))->toThrow(TransaksiTidakDitemukanException::class);
});
