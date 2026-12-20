<?php

use App\Models\Akun;
use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Services\Sistem;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('menampilkan daftar transaksi dan status pembayaran untuk pegawai tanpa memuat detail di awal', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['nama' => 'Nasi Goreng', 'harga' => 20000]);
    $transaksi = Transaksi::factory()->create([
        'idTransaksi' => 'TRX001',
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
        'totalHarga' => 40000,
        'idAkun' => $pegawai->idAkun,
    ]);
    DetailTransaksi::factory()->forMenu($menu, 2)->create([
        'idTransaksi' => $transaksi->idTransaksi,
    ]);

    $this->actingAs($pegawai)
        ->get(route('payments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('HalamanStatusPembayaran')
            ->has('transactions', 1)
            ->where('transactions.0.code', 'TRX001')
            ->where('transactions.0.payment_status', Transaksi::STATUS_BELUM_LUNAS)
            ->where('transactions.0.total_amount', '40000.00')
            ->where('transactions.0.creator', $pegawai->username)
            ->missing('transactions.0.detailTransaksi')
            ->missing('transactions.0.items')
            ->where('selected', null)
        );
});

it('menampilkan detail transaksi pembayaran saat dipilih oleh pegawai', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['nama' => 'Es Teh', 'harga' => 5000]);
    $transaksi = Transaksi::factory()->create([
        'idTransaksi' => 'TRX002',
        'noMeja' => 4,
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
        'totalHarga' => 15000,
        'idAkun' => $pegawai->idAkun,
    ]);
    DetailTransaksi::factory()->forMenu($menu, 3)->create([
        'idTransaksi' => $transaksi->idTransaksi,
    ]);

    $this->actingAs($pegawai)
        ->get(route('payments.show', $transaksi))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('HalamanStatusPembayaran')
            ->has('transactions', 1)
            ->missing('transactions.0.detailTransaksi')
            ->missing('transactions.0.items')
            ->where('selected.idTransaksi', 'TRX002')
            ->where('selected.statusPembayaran', Transaksi::STATUS_BELUM_LUNAS)
            ->where('selected.detailTransaksi.0.nama', 'Es Teh')
            ->where('selected.detailTransaksi.0.jumlah', 3)
            ->where('selected.detailTransaksi.0.subtotal', '15000.00')
            ->where('selected.items.0.menu_name', 'Es Teh')
        );
});

it('menampilkan pesan transaksi tidak ditemukan melalui Sistem::cariTransaksi saat membuka ID tidak terdaftar (SD-22)', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    Transaksi::factory()->create([
        'idTransaksi' => 'TRX001',
        'idAkun' => $pegawai->idAkun,
    ]);

    $this->partialMock(Sistem::class, function ($mock) {
        $mock->shouldReceive('cariTransaksi')->with('TRX99999')->once()->passthru();
    });

    $this->actingAs($pegawai)
        ->get(route('payments.show', 'TRX99999'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('HalamanStatusPembayaran')
            ->has('transactions', 1)
            ->where('transactions.0.idTransaksi', 'TRX001')
            ->where('selected', null)
            ->where('search', 'TRX99999')
            ->where('searchError', 'Transaksi tidak ditemukan.')
        );
});

it('mencari transaksi melalui Sistem::cariTransaksi saat query pencarian dikirim (SD-22)', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['nama' => 'Kopi Susu', 'harga' => 15000]);
    $transaksi = Transaksi::factory()->create([
        'idTransaksi' => 'TRX005',
        'idAkun' => $pegawai->idAkun,
        'totalHarga' => 15000,
    ]);
    DetailTransaksi::factory()->forMenu($menu, 1)->create([
        'idTransaksi' => $transaksi->idTransaksi,
    ]);

    $this->partialMock(Sistem::class, function ($mock) {
        $mock->shouldReceive('cariTransaksi')->with('TRX999')->once()->passthru();
        $mock->shouldReceive('cariTransaksi')->with('trx005')->once()->passthru();
        $mock->shouldReceive('ambilDetailTransaksi')->with('TRX005')->once()->passthru();
    });

    $this->actingAs($pegawai)
        ->get(route('payments.index', ['search' => 'TRX999']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('HalamanStatusPembayaran')
            ->has('transactions', 1)
            ->where('selected', null)
            ->where('search', 'TRX999')
            ->where('searchError', 'Transaksi tidak ditemukan.')
        );

    $this->actingAs($pegawai)
        ->get(route('payments.index', ['search' => 'trx005']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('HalamanStatusPembayaran')
            ->where('selected.idTransaksi', 'TRX005')
            ->where('searchError', null)
        );
});

it('menolak akses detail pembayaran untuk owner dan pengguna tanpa login', function () {
    $owner = Akun::factory()->owner()->create();
    $transaksi = Transaksi::factory()->create();

    $this->get(route('payments.show', $transaksi))->assertRedirect(route('login'));
    $this->actingAs($owner)->get(route('payments.show', $transaksi))->assertForbidden();
});

it('menampilkan halaman pembayaran kosong bila belum ada transaksi', function () {
    $pegawai = Akun::factory()->pegawai()->create();

    $this->actingAs($pegawai)
        ->get(route('payments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('HalamanStatusPembayaran')
            ->has('transactions', 0)
        );
});

it('menolak akses halaman pembayaran untuk owner', function () {
    $owner = Akun::factory()->owner()->create();

    $this->actingAs($owner)->get(route('payments.index'))->assertForbidden();
});

it('menolak akses halaman pembayaran tanpa login', function () {
    $this->get(route('payments.index'))->assertRedirect(route('login'));
});

it('mengubah status dari Belum Lunas menjadi Lunas', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create([
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
        'idAkun' => $pegawai->idAkun,
    ]);

    $response = $this->actingAs($pegawai)->patch(route('payments.update', $transaksi), [
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
    ]);

    $response->assertStatus(303)
        ->assertRedirect(route('payments.index'))
        ->assertSessionHas('success', "Status {$transaksi->idTransaksi} berhasil diperbarui menjadi Lunas.");

    expect($transaksi->fresh()->statusPembayaran)->toBe(Transaksi::STATUS_LUNAS);
});

it('menolak pembalikan status Lunas kembali menjadi Belum Lunas', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create([
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
        'idAkun' => $pegawai->idAkun,
    ]);

    $response = $this->from(route('payments.index'))
        ->actingAs($pegawai)
        ->patch(route('payments.update', $transaksi), [
            'payment_status' => Transaksi::STATUS_BELUM_LUNAS,
        ]);

    $response->assertRedirect(route('payments.index'))
        ->assertSessionHasErrors('statusPembayaran');

    expect($transaksi->fresh()->statusPembayaran)->toBe(Transaksi::STATUS_LUNAS);
});

it('menolak perubahan ke status yang sama', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create([
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
        'idAkun' => $pegawai->idAkun,
    ]);

    $response = $this->from(route('payments.index'))
        ->actingAs($pegawai)
        ->patch(route('payments.update', $transaksi), [
            'statusPembayaran' => Transaksi::STATUS_LUNAS,
        ]);

    $response->assertRedirect(route('payments.index'))
        ->assertSessionHasErrors([
            'statusPembayaran' => 'Status pembayaran sudah Lunas.',
        ]);

    expect($transaksi->fresh()->statusPembayaran)->toBe(Transaksi::STATUS_LUNAS);
});

it('menolak status pembayaran yang tidak dikenal', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create(['idAkun' => $pegawai->idAkun]);

    $this->from(route('payments.index'))
        ->actingAs($pegawai)
        ->patch(route('payments.update', $transaksi), [
            'statusPembayaran' => 'Batal',
        ])
        ->assertSessionHasErrors('statusPembayaran');

    expect($transaksi->fresh()->statusPembayaran)->toBe(Transaksi::STATUS_BELUM_LUNAS);
});

it('tidak menyimpan status secara parsial saat gangguan', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create([
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
        'idAkun' => $pegawai->idAkun,
    ]);

    $failed = false;
    DB::beforeExecuting(function (string $query) use (&$failed): void {
        if (! $failed && str_contains($query, 'update "transaksi"')) {
            $failed = true;

            throw new RuntimeException('database tidak tersedia');
        }
    });

    $response = $this->actingAs($pegawai)->patch(route('payments.update', $transaksi), [
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
    ]);

    $response->assertRedirect(route('payments.index'))
        ->assertSessionHasErrors([
            'statusPembayaran' => 'Status pembayaran tidak dapat diperbarui untuk sementara waktu…',
        ]);

    expect($transaksi->fresh()->statusPembayaran)->toBe(Transaksi::STATUS_BELUM_LUNAS);
});

it('menampilkan 404 saat transaksi yang diubah tidak ditemukan', function () {
    $pegawai = Akun::factory()->pegawai()->create();

    $this->actingAs($pegawai)->patch(route('payments.update', 99999), [
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
    ])->assertNotFound();
});

it('menolak perubahan status pembayaran oleh owner', function () {
    $owner = Akun::factory()->owner()->create();
    $transaksi = Transaksi::factory()->create([
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
    ]);

    $this->actingAs($owner)->patch(route('payments.update', $transaksi), [
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
    ])->assertForbidden();

    expect($transaksi->fresh()->statusPembayaran)->toBe(Transaksi::STATUS_BELUM_LUNAS);
});

it('menolak perubahan status pembayaran tanpa login', function () {
    $transaksi = Transaksi::factory()->create();

    $this->patch(route('payments.update', $transaksi), [
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
    ])->assertRedirect(route('login'));
});

it('mencerminkan status terbaru pada riwayat dan rekapitulasi', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $owner = Akun::factory()->owner()->create();

    $transaksi = Transaksi::factory()->create([
        'tanggal' => now('Asia/Jakarta'),
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
        'totalHarga' => 25000,
        'idAkun' => $pegawai->idAkun,
    ]);

    $this->actingAs($pegawai)->patch(route('payments.update', $transaksi), [
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
    ])->assertStatus(303);

    $this->actingAs($pegawai)
        ->get(route('transactions.show', $transaksi))
        ->assertInertia(fn (Assert $page) => $page
            ->where('selected.payment_status', Transaksi::STATUS_LUNAS)
        );

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.total_amount', '25000.00')
            ->where('summary.paid_amount', '25000.00')
            ->where('summary.unpaid_amount', '0.00')
        );
});
