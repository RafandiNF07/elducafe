<?php

use App\Models\Menu;
use App\Models\PaymentStatusHistory;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;

it('menghubungkan transaksi dengan pembuat, item, dan menu', function () {
    $user = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['price' => 15000]);
    $transaction = Transaction::factory()->create(['created_by' => $user->id]);
    $item = TransactionItem::factory()->forMenu($menu, 2)->create([
        'transaction_id' => $transaction->id,
    ]);

    expect($transaction->creator->is($user))->toBeTrue()
        ->and($transaction->items->contains($item))->toBeTrue()
        ->and($user->transactions->contains($transaction))->toBeTrue()
        ->and($menu->transactionItems->contains($item))->toBeTrue()
        ->and($item->transaction->is($transaction))->toBeTrue()
        ->and($item->menu->is($menu))->toBeTrue();
});

it('mengisi snapshot item dari menu melalui factory', function () {
    $menu = Menu::factory()->create(['name' => 'Nasi Goreng', 'price' => 15000]);

    $item = TransactionItem::factory()->create(['menu_id' => $menu->id]);

    expect($item->menu_name)->toBe('Nasi Goreng')
        ->and($item->unit_price)->toBe(15000)
        ->and($item->subtotal)->toBe($item->unit_price * $item->quantity);
});

it('memfilter transaksi berdasarkan hari WIB dan status', function () {
    $today = now('Asia/Jakarta')->toDateString();
    $yesterday = now('Asia/Jakarta')->subDay()->toDateString();

    $lunasToday = Transaction::factory()->create([
        'transaction_date' => $today,
        'payment_status' => Transaction::STATUS_LUNAS,
    ]);
    $belumLunasToday = Transaction::factory()->create([
        'transaction_date' => $today,
        'payment_status' => Transaction::STATUS_BELUM_LUNAS,
    ]);
    Transaction::factory()->create([
        'transaction_date' => $yesterday,
        'payment_status' => Transaction::STATUS_LUNAS,
    ]);

    expect(Transaction::todayWib()->count())->toBe(2)
        ->and(Transaction::todayWib()->status(Transaction::STATUS_LUNAS)->count())->toBe(1)
        ->and(Transaction::todayWib()->status(Transaction::STATUS_LUNAS)->first()->is($lunasToday))->toBeTrue()
        ->and(Transaction::todayWib()->status(Transaction::STATUS_BELUM_LUNAS)->first()->is($belumLunasToday))->toBeTrue();
});

it('tetap mengambil menu yang sudah dihapus dari item transaksi', function () {
    $menu = Menu::factory()->create();
    $item = TransactionItem::factory()->forMenu($menu)->create();

    $menu->delete();

    expect($item->fresh()->menu)->not->toBeNull()
        ->and($item->fresh()->menu->is($menu))->toBeTrue();
});

it('mengenali peran owner dan pegawai', function () {
    expect(User::factory()->owner()->make()->isOwner())->toBeTrue()
        ->and(User::factory()->owner()->make()->isPegawai())->toBeFalse()
        ->and(User::factory()->pegawai()->make()->isPegawai())->toBeTrue()
        ->and(User::factory()->pegawai()->make()->isOwner())->toBeFalse();
});

it('menghubungkan transaksi dengan riwayat status pembayaran dan pelakunya', function () {
    $pegawai = User::factory()->pegawai()->create();
    $transaction = Transaction::factory()->create();

    $history = PaymentStatusHistory::factory()->create([
        'transaction_id' => $transaction->id,
        'from_status' => Transaction::STATUS_BELUM_LUNAS,
        'to_status' => Transaction::STATUS_LUNAS,
        'reason' => 'Pembayaran tunai diterima',
        'changed_by' => $pegawai->id,
    ]);

    expect($history->transaction->is($transaction))->toBeTrue()
        ->and($history->changedBy->is($pegawai))->toBeTrue()
        ->and($transaction->paymentStatusHistories->contains($history))->toBeTrue();
});
