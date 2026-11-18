<?php

use App\Models\PaymentStatusHistory;
use App\Models\Transaction;
use App\Models\User;
use App\Services\PaymentService;
use Inertia\Testing\AssertableInertia as Assert;

it('menampilkan daftar transaksi dan status pembayaran untuk pegawai', function () {
    $pegawai = User::factory()->pegawai()->create();
    $transaction = Transaction::factory()->create([
        'code' => 'TRX001',
        'payment_status' => Transaction::STATUS_BELUM_LUNAS,
        'total_amount' => 40000,
        'created_by' => $pegawai->id,
    ]);

    PaymentStatusHistory::factory()->create([
        'transaction_id' => $transaction->id,
        'from_status' => Transaction::STATUS_BELUM_LUNAS,
        'to_status' => Transaction::STATUS_LUNAS,
        'reason' => 'Pembayaran tunai diterima',
        'changed_by' => $pegawai->id,
    ]);

    $this->actingAs($pegawai)
        ->get(route('payments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Payments')
            ->has('transactions', 1)
            ->where('transactions.0.code', 'TRX001')
            ->where('transactions.0.payment_status', Transaction::STATUS_BELUM_LUNAS)
            ->where('transactions.0.total_amount', 40000)
            ->has('transactions.0.histories', 1)
            ->where('transactions.0.histories.0.reason', 'Pembayaran tunai diterima')
            ->where('transactions.0.histories.0.changed_by', $pegawai->name)
        );
});

it('menampilkan halaman pembayaran kosong bila belum ada transaksi', function () {
    $pegawai = User::factory()->pegawai()->create();

    $this->actingAs($pegawai)
        ->get(route('payments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Payments')
            ->has('transactions', 0)
        );
});

it('menolak akses halaman pembayaran untuk owner', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->get(route('payments.index'))->assertForbidden();
});

it('menolak akses halaman pembayaran tanpa login', function () {
    $this->get(route('payments.index'))->assertRedirect(route('login'));
});

it('mengubah status dari Belum Lunas menjadi Lunas dengan audit', function () {
    $pegawai = User::factory()->pegawai()->create();
    $transaction = Transaction::factory()->create([
        'payment_status' => Transaction::STATUS_BELUM_LUNAS,
        'created_by' => $pegawai->id,
    ]);

    $response = $this->actingAs($pegawai)->patch(route('payments.update', $transaction), [
        'payment_status' => Transaction::STATUS_LUNAS,
        'reason' => 'Pembayaran tunai sudah diterima',
    ]);

    $response->assertStatus(303)
        ->assertRedirect(route('payments.index'))
        ->assertSessionHas('success', "Status {$transaction->code} berhasil diperbarui menjadi Lunas.");

    expect($transaction->fresh()->payment_status)->toBe(Transaction::STATUS_LUNAS);

    $history = PaymentStatusHistory::where('transaction_id', $transaction->id)->sole();

    expect($history)
        ->from_status->toBe(Transaction::STATUS_BELUM_LUNAS)
        ->to_status->toBe(Transaction::STATUS_LUNAS)
        ->reason->toBe('Pembayaran tunai sudah diterima')
        ->changed_by->toBe($pegawai->id);
});

it('mengubah status dari Lunas kembali menjadi Belum Lunas dengan audit', function () {
    $pegawai = User::factory()->pegawai()->create();
    $transaction = Transaction::factory()->create([
        'payment_status' => Transaction::STATUS_LUNAS,
        'created_by' => $pegawai->id,
    ]);

    $this->actingAs($pegawai)->patch(route('payments.update', $transaction), [
        'payment_status' => Transaction::STATUS_BELUM_LUNAS,
        'reason' => 'Pembayaran dibatalkan pelanggan',
    ])->assertStatus(303);

    expect($transaction->fresh()->payment_status)->toBe(Transaction::STATUS_BELUM_LUNAS);

    $this->assertDatabaseHas('payment_status_histories', [
        'transaction_id' => $transaction->id,
        'from_status' => Transaction::STATUS_LUNAS,
        'to_status' => Transaction::STATUS_BELUM_LUNAS,
        'reason' => 'Pembayaran dibatalkan pelanggan',
        'changed_by' => $pegawai->id,
    ]);
});

it('menolak perubahan status tanpa alasan dan mempertahankan status sebelumnya', function () {
    $pegawai = User::factory()->pegawai()->create();
    $transaction = Transaction::factory()->create([
        'payment_status' => Transaction::STATUS_BELUM_LUNAS,
        'created_by' => $pegawai->id,
    ]);

    $response = $this->from(route('payments.index'))
        ->actingAs($pegawai)
        ->patch(route('payments.update', $transaction), [
            'payment_status' => Transaction::STATUS_LUNAS,
            'reason' => '',
        ]);

    $response->assertRedirect(route('payments.index'))
        ->assertSessionHasErrors('reason');

    expect($transaction->fresh()->payment_status)->toBe(Transaction::STATUS_BELUM_LUNAS)
        ->and(PaymentStatusHistory::count())->toBe(0);
});

it('menolak alasan yang kurang dari lima karakter', function () {
    $pegawai = User::factory()->pegawai()->create();
    $transaction = Transaction::factory()->create(['created_by' => $pegawai->id]);

    $this->from(route('payments.index'))
        ->actingAs($pegawai)
        ->patch(route('payments.update', $transaction), [
            'payment_status' => Transaction::STATUS_LUNAS,
            'reason' => 'ok',
        ])
        ->assertSessionHasErrors([
            'reason' => 'Alasan perubahan minimal 5 karakter.',
        ]);

    expect($transaction->fresh()->payment_status)->toBe(Transaction::STATUS_BELUM_LUNAS)
        ->and(PaymentStatusHistory::count())->toBe(0);
});

it('menolak alasan yang lebih dari 255 karakter', function () {
    $pegawai = User::factory()->pegawai()->create();
    $transaction = Transaction::factory()->create(['created_by' => $pegawai->id]);

    $this->from(route('payments.index'))
        ->actingAs($pegawai)
        ->patch(route('payments.update', $transaction), [
            'payment_status' => Transaction::STATUS_LUNAS,
            'reason' => str_repeat('a', 256),
        ])
        ->assertSessionHasErrors([
            'reason' => 'Alasan perubahan maksimal 255 karakter.',
        ]);

    expect($transaction->fresh()->payment_status)->toBe(Transaction::STATUS_BELUM_LUNAS);
});

it('menolak perubahan ke status yang sama', function () {
    $pegawai = User::factory()->pegawai()->create();
    $transaction = Transaction::factory()->create([
        'payment_status' => Transaction::STATUS_BELUM_LUNAS,
        'created_by' => $pegawai->id,
    ]);

    $response = $this->from(route('payments.index'))
        ->actingAs($pegawai)
        ->patch(route('payments.update', $transaction), [
            'payment_status' => Transaction::STATUS_BELUM_LUNAS,
            'reason' => 'Tidak ada perubahan status',
        ]);

    $response->assertRedirect(route('payments.index'))
        ->assertSessionHasErrors([
            'payment_status' => 'Status pembayaran sudah Belum Lunas.',
        ]);

    expect($transaction->fresh()->payment_status)->toBe(Transaction::STATUS_BELUM_LUNAS)
        ->and(PaymentStatusHistory::count())->toBe(0);
});

it('menolak status pembayaran yang tidak dikenal', function () {
    $pegawai = User::factory()->pegawai()->create();
    $transaction = Transaction::factory()->create(['created_by' => $pegawai->id]);

    $this->from(route('payments.index'))
        ->actingAs($pegawai)
        ->patch(route('payments.update', $transaction), [
            'payment_status' => 'Batal',
            'reason' => 'Alasan yang cukup panjang',
        ])
        ->assertSessionHasErrors('payment_status');

    expect($transaction->fresh()->payment_status)->toBe(Transaction::STATUS_BELUM_LUNAS);
});

it('tidak menyimpan status maupun audit secara parsial saat gangguan', function () {
    $pegawai = User::factory()->pegawai()->create();
    $transaction = Transaction::factory()->create([
        'payment_status' => Transaction::STATUS_BELUM_LUNAS,
        'created_by' => $pegawai->id,
    ]);

    $this->mock(PaymentService::class, function ($mock) {
        $mock->shouldReceive('updateStatus')
            ->once()
            ->andThrow(new RuntimeException('database tidak tersedia'));
    });

    $response = $this->actingAs($pegawai)->patch(route('payments.update', $transaction), [
        'payment_status' => Transaction::STATUS_LUNAS,
        'reason' => 'Pembayaran tunai sudah diterima',
    ]);

    $response->assertRedirect(route('payments.index'))
        ->assertSessionHasErrors([
            'payment_status' => 'Status pembayaran tidak dapat diperbarui untuk sementara waktu…',
        ]);

    expect($transaction->fresh()->payment_status)->toBe(Transaction::STATUS_BELUM_LUNAS)
        ->and(PaymentStatusHistory::count())->toBe(0);
});

it('menampilkan 404 saat transaksi yang diubah tidak ditemukan', function () {
    $pegawai = User::factory()->pegawai()->create();

    $this->actingAs($pegawai)->patch(route('payments.update', 99999), [
        'payment_status' => Transaction::STATUS_LUNAS,
        'reason' => 'Pembayaran tunai sudah diterima',
    ])->assertNotFound();
});

it('menolak perubahan status pembayaran oleh owner', function () {
    $owner = User::factory()->owner()->create();
    $transaction = Transaction::factory()->create([
        'payment_status' => Transaction::STATUS_BELUM_LUNAS,
    ]);

    $this->actingAs($owner)->patch(route('payments.update', $transaction), [
        'payment_status' => Transaction::STATUS_LUNAS,
        'reason' => 'Pembayaran tunai sudah diterima',
    ])->assertForbidden();

    expect($transaction->fresh()->payment_status)->toBe(Transaction::STATUS_BELUM_LUNAS)
        ->and(PaymentStatusHistory::count())->toBe(0);
});

it('menolak perubahan status pembayaran tanpa login', function () {
    $transaction = Transaction::factory()->create();

    $this->patch(route('payments.update', $transaction), [
        'payment_status' => Transaction::STATUS_LUNAS,
        'reason' => 'Pembayaran tunai sudah diterima',
    ])->assertRedirect(route('login'));
});

it('mencerminkan status terbaru pada riwayat dan rekapitulasi', function () {
    $pegawai = User::factory()->pegawai()->create();
    $owner = User::factory()->owner()->create();

    $transaction = Transaction::factory()->create([
        'transaction_date' => now('Asia/Jakarta')->toDateString(),
        'payment_status' => Transaction::STATUS_BELUM_LUNAS,
        'total_amount' => 25000,
        'created_by' => $pegawai->id,
    ]);

    $this->actingAs($pegawai)->patch(route('payments.update', $transaction), [
        'payment_status' => Transaction::STATUS_LUNAS,
        'reason' => 'Pembayaran QR terkonfirmasi',
    ])->assertStatus(303);

    $this->actingAs($pegawai)
        ->get(route('transactions.show', $transaction))
        ->assertInertia(fn (Assert $page) => $page
            ->where('selected.payment_status', Transaction::STATUS_LUNAS)
        );

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.total_amount', 25000)
            ->where('summary.paid_amount', 25000)
            ->where('summary.unpaid_amount', 0)
        );
});
