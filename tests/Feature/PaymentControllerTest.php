<?php

use App\Models\Akun;
use App\Models\Transaksi;
use App\Services\PaymentService;
use Inertia\Testing\AssertableInertia as Assert;

it('menampilkan daftar transaksi dan status pembayaran untuk pegawai', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    Transaksi::factory()->create([
        'idTransaksi' => 'TRX001',
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
        'totalHarga' => 40000,
        'idAkun' => $pegawai->idAkun,
    ]);

    $this->actingAs($pegawai)
        ->get(route('payments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Payments')
            ->has('transactions', 1)
            ->where('transactions.0.code', 'TRX001')
            ->where('transactions.0.payment_status', Transaksi::STATUS_BELUM_LUNAS)
            ->where('transactions.0.total_amount', '40000.00')
            ->has('transactions.0.histories', 0)
            ->where('transactions.0.creator', $pegawai->username)
        );
});

it('menampilkan halaman pembayaran kosong bila belum ada transaksi', function () {
    $pegawai = Akun::factory()->pegawai()->create();

    $this->actingAs($pegawai)
        ->get(route('payments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Payments')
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
        'reason' => 'Pembayaran tunai sudah diterima',
    ]);

    $response->assertStatus(303)
        ->assertRedirect(route('payments.index'))
        ->assertSessionHas('success', "Status {$transaksi->idTransaksi} berhasil diperbarui menjadi Lunas.");

    expect($transaksi->fresh()->statusPembayaran)->toBe(Transaksi::STATUS_LUNAS);
});

it('mengubah status dari Lunas kembali menjadi Belum Lunas', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create([
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
        'idAkun' => $pegawai->idAkun,
    ]);

    $this->actingAs($pegawai)->patch(route('payments.update', $transaksi), [
        'payment_status' => Transaksi::STATUS_BELUM_LUNAS,
        'reason' => 'Pembayaran dibatalkan pelanggan',
    ])->assertStatus(303);

    expect($transaksi->fresh()->statusPembayaran)->toBe(Transaksi::STATUS_BELUM_LUNAS);

    $this->assertDatabaseHas('transaksi', [
        'idTransaksi' => $transaksi->idTransaksi,
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
    ]);
});

it('menolak perubahan status tanpa alasan dan mempertahankan status sebelumnya', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create([
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
        'idAkun' => $pegawai->idAkun,
    ]);

    $response = $this->from(route('payments.index'))
        ->actingAs($pegawai)
        ->patch(route('payments.update', $transaksi), [
            'statusPembayaran' => Transaksi::STATUS_LUNAS,
            'reason' => '',
        ]);

    $response->assertRedirect(route('payments.index'))
        ->assertSessionHasErrors('reason');

    expect($transaksi->fresh()->statusPembayaran)->toBe(Transaksi::STATUS_BELUM_LUNAS);
});

it('menolak alasan yang kurang dari lima karakter', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create(['idAkun' => $pegawai->idAkun]);

    $this->from(route('payments.index'))
        ->actingAs($pegawai)
        ->patch(route('payments.update', $transaksi), [
            'statusPembayaran' => Transaksi::STATUS_LUNAS,
            'reason' => 'ok',
        ])
        ->assertSessionHasErrors([
            'reason' => 'Alasan perubahan minimal 5 karakter.',
        ]);

    expect($transaksi->fresh()->statusPembayaran)->toBe(Transaksi::STATUS_BELUM_LUNAS);
});

it('menolak alasan yang lebih dari 255 karakter', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create(['idAkun' => $pegawai->idAkun]);

    $this->from(route('payments.index'))
        ->actingAs($pegawai)
        ->patch(route('payments.update', $transaksi), [
            'statusPembayaran' => Transaksi::STATUS_LUNAS,
            'reason' => str_repeat('a', 256),
        ])
        ->assertSessionHasErrors([
            'reason' => 'Alasan perubahan maksimal 255 karakter.',
        ]);

    expect($transaksi->fresh()->statusPembayaran)->toBe(Transaksi::STATUS_BELUM_LUNAS);
});

it('menolak perubahan ke status yang sama', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create([
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
        'idAkun' => $pegawai->idAkun,
    ]);

    $response = $this->from(route('payments.index'))
        ->actingAs($pegawai)
        ->patch(route('payments.update', $transaksi), [
            'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
            'reason' => 'Tidak ada perubahan status',
        ]);

    $response->assertRedirect(route('payments.index'))
        ->assertSessionHasErrors([
            'statusPembayaran' => 'Status pembayaran sudah Belum Lunas.',
        ]);

    expect($transaksi->fresh()->statusPembayaran)->toBe(Transaksi::STATUS_BELUM_LUNAS);
});

it('menolak status pembayaran yang tidak dikenal', function () {
    $pegawai = Akun::factory()->pegawai()->create();
    $transaksi = Transaksi::factory()->create(['idAkun' => $pegawai->idAkun]);

    $this->from(route('payments.index'))
        ->actingAs($pegawai)
        ->patch(route('payments.update', $transaksi), [
            'statusPembayaran' => 'Batal',
            'reason' => 'Alasan yang cukup panjang',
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

    $this->mock(PaymentService::class, function ($mock) {
        $mock->shouldReceive('updateStatus')
            ->once()
            ->andThrow(new RuntimeException('database tidak tersedia'));
    });

    $response = $this->actingAs($pegawai)->patch(route('payments.update', $transaksi), [
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
        'reason' => 'Pembayaran tunai sudah diterima',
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
        'reason' => 'Pembayaran tunai sudah diterima',
    ])->assertNotFound();
});

it('menolak perubahan status pembayaran oleh owner', function () {
    $owner = Akun::factory()->owner()->create();
    $transaksi = Transaksi::factory()->create([
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
    ]);

    $this->actingAs($owner)->patch(route('payments.update', $transaksi), [
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
        'reason' => 'Pembayaran tunai sudah diterima',
    ])->assertForbidden();

    expect($transaksi->fresh()->statusPembayaran)->toBe(Transaksi::STATUS_BELUM_LUNAS);
});

it('menolak perubahan status pembayaran tanpa login', function () {
    $transaksi = Transaksi::factory()->create();

    $this->patch(route('payments.update', $transaksi), [
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
        'reason' => 'Pembayaran tunai sudah diterima',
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
        'reason' => 'Pembayaran QR terkonfirmasi',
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
