<?php

use App\Models\Akun;
use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Support\Money;

it('menghubungkan transaksi dengan pembuat, item, dan menu', function () {
    $akun = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['harga' => 15000]);
    $transaksi = Transaksi::factory()->create(['idAkun' => $akun->idAkun]);
    $detail = DetailTransaksi::factory()->forMenu($menu, 2)->create([
        'idTransaksi' => $transaksi->idTransaksi,
    ]);

    expect($transaksi->akun->is($akun))->toBeTrue()
        ->and($transaksi->detailTransaksi->contains($detail))->toBeTrue()
        ->and($akun->transaksi->contains($transaksi))->toBeTrue()
        ->and($menu->detailTransaksi->contains($detail))->toBeTrue()
        ->and($detail->transaksi->is($transaksi))->toBeTrue()
        ->and($detail->menu->is($menu))->toBeTrue();
});

it('mengisi harga satuan dan subtotal item dari menu melalui factory', function () {
    $menu = Menu::factory()->create(['nama' => 'Nasi Goreng', 'harga' => 15000]);

    $detail = DetailTransaksi::factory()->create(['idMenu' => $menu->idMenu]);

    expect($detail->menu->nama)->toBe('Nasi Goreng')
        ->and($detail->hargaSatuan)->toBe('15000.00')
        ->and(Money::toCents($detail->subtotal))->toBe(Money::toCents($detail->hargaSatuan) * $detail->jumlah)
        ->and($detail->hitungSubtotal())->toBe($detail->subtotal);
});

it('memfilter transaksi berdasarkan hari WIB dan status', function () {
    $today = now('Asia/Jakarta');
    $yesterday = now('Asia/Jakarta')->subDay();

    $lunasToday = Transaksi::factory()->create([
        'tanggal' => $today,
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
    ]);
    $belumLunasToday = Transaksi::factory()->create([
        'tanggal' => $today,
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
    ]);
    Transaksi::factory()->create([
        'tanggal' => $yesterday,
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
    ]);

    expect(Transaksi::todayWib()->count())->toBe(2)
        ->and(Transaksi::todayWib()->status(Transaksi::STATUS_LUNAS)->count())->toBe(1)
        ->and(Transaksi::todayWib()->status(Transaksi::STATUS_LUNAS)->first()->is($lunasToday))->toBeTrue()
        ->and(Transaksi::todayWib()->status(Transaksi::STATUS_BELUM_LUNAS)->first()->is($belumLunasToday))->toBeTrue();
});

it('tetap mengambil menu yang sudah dihapus dari item transaksi', function () {
    $menu = Menu::factory()->create();
    $detail = DetailTransaksi::factory()->forMenu($menu)->create();

    $menu->delete();

    expect($detail->fresh()->menu)->not->toBeNull()
        ->and($detail->fresh()->menu->is($menu))->toBeTrue();
});

it('mengenali peran owner dan pegawai', function () {
    expect(Akun::factory()->owner()->make()->isOwner())->toBeTrue()
        ->and(Akun::factory()->owner()->make()->isPegawai())->toBeFalse()
        ->and(Akun::factory()->pegawai()->make()->isPegawai())->toBeTrue()
        ->and(Akun::factory()->pegawai()->make()->isOwner())->toBeFalse();
});

it('menyimpan status pembayaran terbaru pada transaksi', function () {
    $transaksi = Transaksi::factory()->create([
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
    ]);

    Transaksi::perbaruiStatusPembayaran($transaksi->idTransaksi, Transaksi::STATUS_LUNAS);

    expect($transaksi->fresh()->statusPembayaran)->toBe(Transaksi::STATUS_LUNAS);
});
