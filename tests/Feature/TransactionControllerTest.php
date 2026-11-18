<?php

use App\Models\Menu;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('menampilkan riwayat transaksi untuk owner dan pegawai', function (string $role) {
    $user = User::factory()->{$role}()->create();
    $menu = Menu::factory()->create(['name' => 'Nasi Goreng', 'price' => 15000]);
    $transaction = Transaction::factory()->create([
        'code' => 'TRX001',
        'table_number' => 8,
        'total_amount' => 40000,
        'created_by' => User::factory()->pegawai()->create()->id,
    ]);
    TransactionItem::factory()->forMenu($menu, 2)->create(['transaction_id' => $transaction->id]);

    $this->actingAs($user)
        ->get(route('transactions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Transactions')
            ->has('transactions.data', 1)
            ->where('transactions.data.0.code', 'TRX001')
            ->where('transactions.data.0.table_number', 8)
            ->where('transactions.data.0.total_amount', 40000)
            ->where('transactions.data.0.items.0.menu_name', 'Nasi Goreng')
            ->where('selected', null)
        );
})->with(['owner', 'pegawai']);

it('menampilkan detail transaksi saat dipilih', function (string $role) {
    $user = User::factory()->{$role}()->create();
    $menu = Menu::factory()->create(['name' => 'Es Teh', 'price' => 5000]);
    $transaction = Transaction::factory()->create([
        'code' => 'TRX002',
        'table_number' => 5,
        'total_amount' => 25000,
        'payment_status' => Transaction::STATUS_BELUM_LUNAS,
    ]);
    TransactionItem::factory()->forMenu($menu, 5)->create(['transaction_id' => $transaction->id]);

    $this->actingAs($user)
        ->get(route('transactions.show', $transaction))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Transactions')
            ->where('selected.id', $transaction->id)
            ->where('selected.code', 'TRX002')
            ->where('selected.payment_status', Transaction::STATUS_BELUM_LUNAS)
            ->where('selected.items.0.menu_name', 'Es Teh')
            ->where('selected.items.0.quantity', 5)
            ->where('selected.items.0.subtotal', 25000)
        );
})->with(['owner', 'pegawai']);

it('menampilkan empty state bila belum ada riwayat transaksi', function () {
    $pegawai = User::factory()->pegawai()->create();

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
    $pegawai = User::factory()->pegawai()->create();
    $today = now('Asia/Jakarta')->toDateString();
    $yesterday = now('Asia/Jakarta')->subDay()->toDateString();

    Transaction::factory()->create(['code' => 'TRXHARIINI', 'transaction_date' => $today]);
    Transaction::factory()->create(['code' => 'TRXKEMARIN', 'transaction_date' => $yesterday]);

    $this->actingAs($pegawai)
        ->get(route('transactions.index', ['date' => $today]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filterDate', $today)
            ->has('transactions.data', 1)
            ->where('transactions.data.0.code', 'TRXHARIINI')
        );
});

it('mengabaikan filter tanggal yang tidak valid', function () {
    $pegawai = User::factory()->pegawai()->create();
    Transaction::factory()->create(['transaction_date' => now('Asia/Jakarta')->toDateString()]);

    $this->actingAs($pegawai)
        ->get(route('transactions.index', ['date' => 'bukan-tanggal']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filterDate', null)
            ->has('transactions.data', 1)
        );
});

it('mengurutkan riwayat dari tanggal terbaru', function () {
    $pegawai = User::factory()->pegawai()->create();
    $today = now('Asia/Jakarta')->toDateString();
    $yesterday = now('Asia/Jakarta')->subDay()->toDateString();

    Transaction::factory()->create(['code' => 'TRXLAMA', 'transaction_date' => $yesterday]);
    Transaction::factory()->create(['code' => 'TRXBARU', 'transaction_date' => $today]);

    $this->actingAs($pegawai)
        ->get(route('transactions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('transactions.data.0.code', 'TRXBARU')
            ->where('transactions.data.1.code', 'TRXLAMA')
        );
});

it('membatasi riwayat menjadi dua puluh baris per halaman', function () {
    $pegawai = User::factory()->pegawai()->create();
    Transaction::factory()->count(21)->create([
        'transaction_date' => now('Asia/Jakarta')->toDateString(),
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
    $pegawai = User::factory()->pegawai()->create();
    $transaction = Transaction::factory()->create([
        'payment_status' => Transaction::STATUS_BELUM_LUNAS,
    ]);

    $transaction->update(['payment_status' => Transaction::STATUS_LUNAS]);

    $this->actingAs($pegawai)
        ->get(route('transactions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('transactions.data.0.payment_status', Transaction::STATUS_LUNAS)
        );

    $this->actingAs($pegawai)
        ->get(route('transactions.show', $transaction))
        ->assertInertia(fn (Assert $page) => $page
            ->where('selected.payment_status', Transaction::STATUS_LUNAS)
        );
});

it('tidak mengubah data saat riwayat hanya dibuka', function () {
    $owner = User::factory()->owner()->create();
    $transaction = Transaction::factory()->create([
        'table_number' => 5,
        'total_amount' => 40000,
        'payment_status' => Transaction::STATUS_BELUM_LUNAS,
    ]);
    $item = TransactionItem::factory()->forMenu(
        Menu::factory()->create(['price' => 15000]),
        2,
    )->create(['transaction_id' => $transaction->id]);

    $snapshot = [
        'transaction' => $transaction->fresh()->toArray(),
        'item' => $item->fresh()->toArray(),
    ];

    $this->actingAs($owner)->get(route('transactions.show', $transaction))->assertOk();

    expect($transaction->fresh()->toArray())->toBe($snapshot['transaction'])
        ->and($item->fresh()->toArray())->toBe($snapshot['item']);
});

it('menampilkan 404 saat transaksi riwayat tidak ditemukan', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->get(route('transactions.show', 99999))->assertNotFound();
});

it('menolak akses riwayat tanpa login', function () {
    $transaction = Transaction::factory()->create();

    $this->get(route('transactions.index'))->assertRedirect(route('login'));
    $this->get(route('transactions.show', $transaction))->assertRedirect(route('login'));
});

it('menampilkan pesan saat riwayat gagal diambil', function () {
    $pegawai = User::factory()->pegawai()->create();

    // Savepoint agar kegagalan query tidak membatalkan transaksi RefreshDatabase.
    DB::beginTransaction();
    DB::statement('ALTER TABLE transactions RENAME TO transactions_riwayat_backup');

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
