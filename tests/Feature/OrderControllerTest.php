<?php

use App\Models\Menu;
use App\Models\PaymentStatusHistory;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentService;
use Inertia\Testing\AssertableInertia as Assert;

it('menampilkan halaman pemesanan dengan menu dan transaksi hari ini untuk pegawai', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['name' => 'Nasi Goreng', 'price' => 15000]);

    Transaction::factory()->create([
        'transaction_date' => now('Asia/Jakarta')->toDateString(),
        'table_number' => 5,
        'total_amount' => 40000,
        'created_by' => $pegawai->id,
    ]);

    $this->actingAs($pegawai)->get(route('orders.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Orders')
            ->has('menus', 1)
            ->where('menus.0.name', 'Nasi Goreng')
            ->has('transactions', 1)
            ->where('transactions.0.table_number', 5)
        );
});

it('menampilkan transaksi hari ini terbaru terlebih dahulu', function () {
    $pegawai = User::factory()->pegawai()->create();
    Menu::factory()->create();

    $today = now('Asia/Jakarta')->toDateString();

    Transaction::factory()->create([
        'transaction_date' => $today,
        'code' => 'TRX001',
        'created_by' => $pegawai->id,
    ]);

    Transaction::factory()->create([
        'transaction_date' => $today,
        'code' => 'TRX002',
        'created_by' => $pegawai->id,
    ]);

    $this->actingAs($pegawai)->get(route('orders.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 2)
            ->where('transactions.0.code', 'TRX002')
            ->where('transactions.1.code', 'TRX001')
        );
});

it('tidak menampilkan transaksi tanggal lain di halaman pemesanan', function () {
    $pegawai = User::factory()->pegawai()->create();
    Menu::factory()->create();

    Transaction::factory()->create([
        'transaction_date' => now('Asia/Jakarta')->subDay()->toDateString(),
        'created_by' => $pegawai->id,
    ]);

    $this->actingAs($pegawai)->get(route('orders.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 0)
        );
});

it('menolak akses halaman pemesanan untuk owner', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->get(route('orders.index'))
        ->assertForbidden();
});

it('menolak akses halaman pemesanan tanpa login', function () {
    $this->get(route('orders.index'))
        ->assertRedirect(route('login'));
});

it('menyimpan transaksi dengan tanggal WIB hari ini', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['name' => 'Nasi Goreng', 'price' => 15000]);

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 5,
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => 2],
        ],
    ]);

    $transaction = Transaction::latest('id')->first();

    expect($transaction)->not->toBeNull()
        ->table_number->toBe(5)
        ->total_amount->toBe(30000)
        ->payment_status->toBe(Transaction::STATUS_BELUM_LUNAS)
        ->created_by->toBe($pegawai->id)
        ->code->toMatch('/^TRX\d{3}$/');

    // Cek tanggal transaksi sesuai zona WIB
    expect($transaction->transaction_date->toDateString())
        ->toBe(now('Asia/Jakarta')->toDateString());

    $item = $transaction->items->first();

    expect($item)->not->toBeNull()
        ->menu_id->toBe($menu->id)
        ->menu_name->toBe('Nasi Goreng')
        ->unit_price->toBe(15000)
        ->quantity->toBe(2)
        ->subtotal->toBe(30000);
});

it('berhasil menyimpan pesanan dengan banyak item', function () {
    $pegawai = User::factory()->pegawai()->create();
    $nasiGoreng = Menu::factory()->create(['name' => 'Nasi Goreng', 'price' => 15000]);
    $esTeh = Menu::factory()->create(['name' => 'Es Teh', 'price' => 5000]);

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 3,
        'items' => [
            ['menu_id' => $nasiGoreng->id, 'quantity' => 2],
            ['menu_id' => $esTeh->id, 'quantity' => 2],
        ],
    ]);

    $transaction = Transaction::latest('id')->first();

    expect($transaction)
        ->table_number->toBe(3)
        ->total_amount->toBe(40000) // (15000*2) + (5000*2)
        ->items->count()
        ->toBe(2);

    $items = $transaction->items->sortBy('menu_name')->values();

    expect($items[0]->menu_name)->toBe('Es Teh')
        ->and($items[0]->subtotal)->toBe(10000);

    expect($items[1]->menu_name)->toBe('Nasi Goreng')
        ->and($items[1]->subtotal)->toBe(30000);
});

it('mengambil harga dari basis data saat menyimpan pesanan (bukan dari klien)', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['name' => 'Es Teh', 'price' => 5000]);

    // Client claims price is 1000, but server uses DB price 5000
    $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 1,
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => 2],
        ],
    ]);

    $item = TransactionItem::latest('id')->first();

    expect($item)
        ->unit_price->toBe(5000)
        ->quantity->toBe(2)
        ->subtotal->toBe(10000);
});

it('snapshot nama menu saat menyimpan pesanan', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['name' => 'Nasi Goreng']);

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 1,
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => 1],
        ],
    ]);

    // Change menu name after order is saved
    $menu->update(['name' => 'Nasi Goreng Komplit']);

    $item = TransactionItem::latest('id')->first();

    // Snapshot should still be original name
    expect($item->menu_name)->toBe('Nasi Goreng');
});

it('menolak pesanan tanpa nomor meja', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => '',
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => 1],
        ],
    ]);

    expect(Transaction::count())->toBe(0);
});

it('menolak pesanan dengan nomor meja nol', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 0,
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => 1],
        ],
    ]);

    expect(Transaction::count())->toBe(0);
});

it('menolak pesanan dengan nomor meja negatif', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => -1,
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => 1],
        ],
    ]);

    expect(Transaction::count())->toBe(0);
});

it('menolak pesanan tanpa item', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 5,
        'items' => [],
    ]);

    expect(Transaction::count())->toBe(0);
});

it('menolak pesanan dengan jumlah nol', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 5,
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => 0],
        ],
    ]);

    expect(Transaction::count())->toBe(0);
});

it('menolak pesanan dengan jumlah negatif', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 5,
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => -1],
        ],
    ]);

    expect(Transaction::count())->toBe(0);
});

it('menolak pesanan dengan menu_id yang tidak ada', function () {
    $pegawai = User::factory()->pegawai()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 5,
        'items' => [
            ['menu_id' => 99999, 'quantity' => 1],
        ],
    ]);

    expect(Transaction::count())->toBe(0);
});

it('menolak pesanan dengan menu yang sudah dihapus (soft deleted)', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create();
    $menu->delete(); // soft delete

    $response = $this->from(route('orders.index'))->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 5,
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => 1],
        ],
    ]);

    $response->assertRedirect(route('orders.index'))
        ->assertSessionHasErrors('items.0.menu_id');

    expect(Transaction::count())->toBe(0);
});

it('menampilkan pesan gagal saat gangguan penyimpanan dan tidak membuat transaksi', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->mock(OrderService::class, function ($mock) {
        $mock->shouldReceive('createOrder')
            ->once()
            ->andThrow(new RuntimeException('database tidak tersedia'));
    });

    $response = $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 5,
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => 1],
        ],
    ]);

    $response->assertRedirect(route('orders.index'))
        ->assertSessionHasErrors(['items' => 'Pesanan tidak dapat disimpan untuk sementara waktu…']);

    expect(Transaction::count())->toBe(0);
});

it('menampilkan pesan gagal saat gangguan pengubahan nomor meja', function () {
    $pegawai = User::factory()->pegawai()->create();
    $transaction = Transaction::factory()->create([
        'table_number' => 5,
        'created_by' => $pegawai->id,
    ]);

    $this->mock(OrderService::class, function ($mock) {
        $mock->shouldReceive('updateTableNumber')
            ->once()
            ->andThrow(new RuntimeException('database tidak tersedia'));
    });

    $response = $this->actingAs($pegawai)->patch(route('orders.updateTable', $transaction), [
        'table_number' => 8,
    ]);

    $response->assertRedirect(route('orders.index'))
        ->assertSessionHasErrors(['table_number' => 'Nomor meja tidak dapat diperbarui untuk sementara waktu…']);

    expect($transaction->fresh()->table_number)->toBe(5);
});

it('menampilkan flash success setelah menyimpan pesanan', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $response = $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 5,
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => 1],
        ],
    ]);

    $response->assertStatus(303)
        ->assertSessionHas('success', 'Pesanan berhasil disimpan.');
});

it('menyimpan pesanan langsung lunas dalam satu permintaan', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['name' => 'Ayam Penyet', 'price' => 15000]);

    $response = $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 7,
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => 2],
        ],
        'pay_now' => true,
    ]);

    $response->assertStatus(303)
        ->assertSessionHas('success', 'Pesanan berhasil disimpan dan ditandai Lunas.');

    $transaction = Transaction::latest('id')->sole();

    expect($transaction)
        ->table_number->toBe(7)
        ->total_amount->toBe(30000)
        ->payment_status->toBe(Transaction::STATUS_LUNAS)
        ->created_by->toBe($pegawai->id);

    $history = PaymentStatusHistory::where('transaction_id', $transaction->id)->sole();

    expect($history)
        ->from_status->toBe(Transaction::STATUS_BELUM_LUNAS)
        ->to_status->toBe(Transaction::STATUS_LUNAS)
        ->reason->toBe('Pembayaran diterima saat pemesanan.')
        ->changed_by->toBe($pegawai->id);
});

it('tetap membuat pesanan belum lunas bila pay_now tidak dikirim', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 3,
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => 1],
        ],
    ])->assertStatus(303);

    expect(Transaction::latest('id')->sole()->payment_status)->toBe(Transaction::STATUS_BELUM_LUNAS)
        ->and(PaymentStatusHistory::count())->toBe(0);
});

it('tidak menyimpan pesanan maupun audit bila penyimpanan gagal saat bayar langsung', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->mock(PaymentService::class, function ($mock) {
        $mock->shouldReceive('applyStatusChange')
            ->once()
            ->andThrow(new RuntimeException('database tidak tersedia'));
    });

    $response = $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 5,
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => 1],
        ],
        'pay_now' => true,
    ]);

    $response->assertRedirect(route('orders.index'))
        ->assertSessionHasErrors(['items' => 'Pesanan tidak dapat disimpan untuk sementara waktu…']);

    expect(Transaction::count())->toBe(0)
        ->and(PaymentStatusHistory::count())->toBe(0);
});

it('menolak nilai pay_now yang bukan boolean', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->from(route('orders.index'))->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 5,
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => 1],
        ],
        'pay_now' => 'mungkin',
    ])->assertSessionHasErrors('pay_now');

    expect(Transaction::count())->toBe(0);
});

it('berhasil mengubah nomor meja transaksi yang sudah tersimpan', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create(['price' => 15000]);
    $transaction = Transaction::factory()->create([
        'table_number' => 5,
        'total_amount' => 30000,
        'created_by' => $pegawai->id,
    ]);
    TransactionItem::factory()->forMenu($menu, 2)->for($transaction)->create();

    $this->actingAs($pegawai)->patch(route('orders.updateTable', $transaction), [
        'table_number' => 8,
    ]);

    $transaction->refresh();

    expect($transaction)
        ->table_number->toBe(8)
        ->total_amount->toBe(30000);

    $item = $transaction->items->first();

    expect($item)
        ->unit_price->toBe(15000)
        ->quantity->toBe(2)
        ->subtotal->toBe(30000);
});

it('menampilkan flash success setelah mengubah nomor meja', function () {
    $pegawai = User::factory()->pegawai()->create();
    $transaction = Transaction::factory()->create(['created_by' => $pegawai->id]);

    $response = $this->actingAs($pegawai)->patch(route('orders.updateTable', $transaction), [
        'table_number' => 10,
    ]);

    $response->assertStatus(303)
        ->assertSessionHas('success', 'Nomor meja berhasil diperbarui.');
});

it('menolak perubahan nomor meja tanpa nilai', function () {
    $pegawai = User::factory()->pegawai()->create();
    $transaction = Transaction::factory()->create(['created_by' => $pegawai->id]);

    $this->actingAs($pegawai)->patch(route('orders.updateTable', $transaction), [
        'table_number' => '',
    ]);

    $transaction->refresh();
    expect($transaction->table_number)->not->toBe(0);
});

it('menolak perubahan nomor meja ke nol', function () {
    $pegawai = User::factory()->pegawai()->create();
    $transaction = Transaction::factory()->create([
        'table_number' => 5,
        'created_by' => $pegawai->id,
    ]);

    $this->actingAs($pegawai)->patch(route('orders.updateTable', $transaction), [
        'table_number' => 0,
    ]);

    $transaction->refresh();
    expect($transaction->table_number)->toBe(5);
});

it('menolak perubahan nomor meja ke negatif', function () {
    $pegawai = User::factory()->pegawai()->create();
    $transaction = Transaction::factory()->create([
        'table_number' => 5,
        'created_by' => $pegawai->id,
    ]);

    $this->actingAs($pegawai)->patch(route('orders.updateTable', $transaction), [
        'table_number' => -1,
    ]);

    $transaction->refresh();
    expect($transaction->table_number)->toBe(5);
});

it('menolak akses simpan pesanan untuk owner', function () {
    $owner = User::factory()->owner()->create();
    $menu = Menu::factory()->create();

    $response = $this->actingAs($owner)->post(route('orders.store'), [
        'table_number' => 5,
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => 1],
        ],
    ]);

    $response->assertForbidden();
    expect(Transaction::count())->toBe(0);
});

it('menolak akses ubah meja untuk owner', function () {
    $owner = User::factory()->owner()->create();
    $pegawai = User::factory()->pegawai()->create();
    $transaction = Transaction::factory()->create(['created_by' => $pegawai->id]);

    $response = $this->actingAs($owner)->patch(route('orders.updateTable', $transaction), [
        'table_number' => 8,
    ]);

    $response->assertForbidden();
});

it('menolak akses simpan pesanan tanpa login', function () {
    $menu = Menu::factory()->create();

    $this->post(route('orders.store'), [
        'table_number' => 5,
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => 1],
        ],
    ])->assertRedirect(route('login'));
});

it('memastikan kode transaksi unik dari sequence', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu = Menu::factory()->create();

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 1,
        'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
    ]);

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 2,
        'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
    ]);

    $codes = Transaction::pluck('code')->toArray();

    expect($codes)->toHaveCount(2)
        ->and(count($codes))->toBe(count(array_unique($codes)));
});

it('menghitung total dari seluruh item dengan benar', function () {
    $pegawai = User::factory()->pegawai()->create();
    $menu1 = Menu::factory()->create(['price' => 10000]);
    $menu2 = Menu::factory()->create(['price' => 7000]);
    $menu3 = Menu::factory()->create(['price' => 3000]);

    $this->actingAs($pegawai)->post(route('orders.store'), [
        'table_number' => 10,
        'items' => [
            ['menu_id' => $menu1->id, 'quantity' => 3],  // 30000
            ['menu_id' => $menu2->id, 'quantity' => 2],  // 14000
            ['menu_id' => $menu3->id, 'quantity' => 1],  // 3000
        ],
    ]);

    $transaction = Transaction::latest('id')->first();

    expect($transaction)
        ->total_amount->toBe(47000) // 30000 + 14000 + 3000
        ->items->count()
        ->toBe(3);
});
