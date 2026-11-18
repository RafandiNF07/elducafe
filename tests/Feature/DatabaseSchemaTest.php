<?php

use App\Models\Menu;
use App\Models\PaymentStatusHistory;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('membuat tabel inti tanpa tabel framework yang tidak dipakai', function () {
    expect(Schema::hasTable('users'))->toBeTrue()
        ->and(Schema::hasTable('menus'))->toBeTrue()
        ->and(Schema::hasTable('transactions'))->toBeTrue()
        ->and(Schema::hasTable('transaction_items'))->toBeTrue()
        ->and(Schema::hasTable('payment_status_histories'))->toBeTrue()
        ->and(Schema::hasTable('cache'))->toBeTrue()
        ->and(Schema::hasTable('cache_locks'))->toBeTrue()
        ->and(Schema::hasTable('sessions'))->toBeFalse()
        ->and(Schema::hasTable('password_reset_tokens'))->toBeFalse()
        ->and(Schema::hasTable('jobs'))->toBeFalse()
        ->and(Schema::hasTable('job_batches'))->toBeFalse()
        ->and(Schema::hasTable('failed_jobs'))->toBeFalse();
});

it('menolak role pengguna di luar owner dan pegawai', function () {
    expect(fn () => DB::table('users')->insert([
        'name' => 'Admin',
        'username' => 'admin',
        'password' => 'rahasia',
        'role' => 'admin',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('menolak harga menu nol atau negatif', function (int $price) {
    expect(fn () => DB::table('menus')->insert([
        'name' => 'Menu Uji',
        'price' => $price,
        'category' => Menu::CATEGORY_MAKANAN,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
})->with([0, -1]);

it('menolak kategori menu di luar Makanan dan Minuman', function () {
    expect(fn () => DB::table('menus')->insert([
        'name' => 'Menu Uji',
        'price' => 15000,
        'category' => 'Lainnya',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('menolak nama menu aktif yang duplikat', function () {
    Menu::factory()->create(['name' => 'Nasi Goreng']);

    expect(fn () => Menu::factory()->create(['name' => 'Nasi Goreng']))
        ->toThrow(QueryException::class);
});

it('mengizinkan nama menu dipakai lagi setelah soft delete', function () {
    $menu = Menu::factory()->create(['name' => 'Nasi Goreng']);
    $menu->delete();

    $replacement = Menu::factory()->create(['name' => 'Nasi Goreng']);

    expect($replacement->exists)->toBeTrue()
        ->and(Menu::withTrashed()->where('name', 'Nasi Goreng')->count())->toBe(2);
});

it('menolak nomor meja nol atau negatif', function (int $tableNumber) {
    $user = User::factory()->pegawai()->create();

    expect(fn () => Transaction::factory()->create([
        'table_number' => $tableNumber,
        'created_by' => $user->id,
    ]))->toThrow(QueryException::class);
})->with([0, -1]);

it('menolak status pembayaran di luar Belum Lunas dan Lunas', function () {
    $user = User::factory()->pegawai()->create();

    expect(fn () => Transaction::factory()->create([
        'payment_status' => 'Batal',
        'created_by' => $user->id,
    ]))->toThrow(QueryException::class);
});

it('menolak riwayat perubahan status ke status yang sama', function () {
    expect(fn () => PaymentStatusHistory::factory()->create([
        'from_status' => Transaction::STATUS_LUNAS,
        'to_status' => Transaction::STATUS_LUNAS,
    ]))->toThrow(QueryException::class);
});

it('menolak riwayat perubahan dengan status tidak dikenal', function () {
    expect(fn () => PaymentStatusHistory::factory()->create([
        'to_status' => 'Batal',
    ]))->toThrow(QueryException::class);
});

it('menolak alasan audit yang kurang dari lima karakter', function () {
    expect(fn () => PaymentStatusHistory::factory()->create([
        'reason' => 'ok',
    ]))->toThrow(QueryException::class);
});

it('menolak jumlah item nol atau negatif', function (int $quantity) {
    $menu = Menu::factory()->create(['price' => 15000]);
    $transaction = Transaction::factory()->create();

    expect(fn () => TransactionItem::factory()->forMenu($menu, $quantity)->create([
        'transaction_id' => $transaction->id,
    ]))->toThrow(QueryException::class);
})->with([0, -1]);

it('menolak subtotal yang tidak sama dengan harga satuan kali jumlah', function () {
    $menu = Menu::factory()->create(['price' => 15000]);
    $transaction = Transaction::factory()->create();

    expect(fn () => TransactionItem::factory()->forMenu($menu, 2)->create([
        'transaction_id' => $transaction->id,
        'subtotal' => 1,
    ]))->toThrow(QueryException::class);
});

it('menolak penghapusan permanen menu yang dipakai transaksi', function () {
    $menu = Menu::factory()->create();
    $transaction = Transaction::factory()->create();
    TransactionItem::factory()->forMenu($menu)->create([
        'transaction_id' => $transaction->id,
    ]);

    expect(fn () => $menu->forceDelete())->toThrow(QueryException::class);
});

it('menghapus item saat transaksi dihapus', function () {
    $menu = Menu::factory()->create();
    $transaction = Transaction::factory()->create();
    $item = TransactionItem::factory()->forMenu($menu)->create([
        'transaction_id' => $transaction->id,
    ]);

    $transaction->delete();

    expect(TransactionItem::find($item->id))->toBeNull();
});

it('menolak penghapusan pengguna yang membuat transaksi', function () {
    $user = User::factory()->pegawai()->create();
    Transaction::factory()->create(['created_by' => $user->id]);

    expect(fn () => $user->delete())->toThrow(QueryException::class);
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
    $user = User::factory()->pegawai()->create();
    Transaction::factory()->create([
        'code' => 'TRXDUPLIKAT',
        'created_by' => $user->id,
    ]);

    expect(fn () => Transaction::factory()->create([
        'code' => 'TRXDUPLIKAT',
        'created_by' => $user->id,
    ]))->toThrow(QueryException::class);
});

it('tetap menghasilkan kode unik setelah urutan melewati 999', function () {
    $original = DB::selectOne('SELECT last_value, is_called FROM transaction_code_seq');
    $wasCalled = in_array($original->is_called, [true, 't', '1'], true);

    DB::statement("SELECT setval('transaction_code_seq', 999, false)");

    try {
        $first = Transaction::factory()->create();
        $second = Transaction::factory()->create();

        expect($first->code)->toBe('TRX999')
            ->and($second->code)->toBe('TRX1000');
    } finally {
        DB::statement(sprintf(
            "SELECT setval('transaction_code_seq', %d, %s)",
            (int) $original->last_value,
            $wasCalled ? 'true' : 'false',
        ));
    }
});

it('membuat akun owner dan pegawai dengan role yang benar', function () {
    $this->seed();

    expect(User::where('username', 'owner')->value('role'))->toBe(User::ROLE_OWNER)
        ->and(User::where('username', 'pegawai')->value('role'))->toBe(User::ROLE_PEGAWAI);
});

it('membuat daftar menu contoh dari foto menu', function () {
    $this->seed();

    expect(Menu::count())->toBe(63);

    $this->assertDatabaseHas('menus', [
        'name' => 'Ayam Penyet',
        'price' => 15000,
        'category' => Menu::CATEGORY_MAKANAN,
    ]);
    $this->assertDatabaseHas('menus', [
        'name' => 'Kopi Gula Aren',
        'price' => 18000,
        'category' => Menu::CATEGORY_MINUMAN,
    ]);
    $this->assertDatabaseHas('menus', [
        'name' => 'Juice Jeruk',
        'price' => 10000,
        'category' => Menu::CATEGORY_MINUMAN,
    ]);
});

it('tidak menggandakan data saat seeder dijalankan ulang', function () {
    $this->seed();
    $this->seed();

    expect(User::count())->toBe(2)
        ->and(Menu::count())->toBe(63);
});

it('memulihkan menu contoh yang sudah dihapus saat seeder dijalankan ulang', function () {
    $this->seed();

    Menu::where('name', 'Ayam Penyet')->firstOrFail()->delete();

    $this->seed();

    expect(Menu::where('name', 'Ayam Penyet')->count())->toBe(1)
        ->and(Menu::withTrashed()->where('name', 'Ayam Penyet')->count())->toBe(1);
});

it('membuat kode transaksi otomatis saat transaksi disimpan', function () {
    $transaction = Transaction::factory()->create();

    expect($transaction->code)->toMatch('/^TRX\d+$/');
});

it('tidak memakai sequence saat transaksi hanya dibuat di memori', function () {
    $before = DB::selectOne('SELECT last_value, is_called FROM transaction_code_seq');

    $transaction = Transaction::factory()->make();

    $after = DB::selectOne('SELECT last_value, is_called FROM transaction_code_seq');

    expect($transaction->code)->toBeNull()
        ->and($after->last_value)->toBe($before->last_value)
        ->and($after->is_called)->toBe($before->is_called);
});
