<?php

use App\Models\Transaction;
use App\Models\User;
use App\Services\ReportService;
use Carbon\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

it('menghitung total nilai, lunas, dan belum lunas untuk hari ini', function () {
    $owner = User::factory()->owner()->create();
    $today = now('Asia/Jakarta')->toDateString();

    Transaction::factory()->create([
        'transaction_date' => $today,
        'total_amount' => 40000,
        'payment_status' => Transaction::STATUS_LUNAS,
    ]);
    Transaction::factory()->create([
        'transaction_date' => $today,
        'total_amount' => 25000,
        'payment_status' => Transaction::STATUS_BELUM_LUNAS,
    ]);
    Transaction::factory()->create([
        'transaction_date' => $today,
        'total_amount' => 30000,
        'payment_status' => Transaction::STATUS_LUNAS,
    ]);

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ReportsDaily')
            ->where('summary.date', $today)
            ->where('summary.total_amount', 95000)
            ->where('summary.paid_amount', 70000)
            ->where('summary.unpaid_amount', 25000)
            ->where('summary.transaction_count', 3)
        );
});

it('menghitung rekapitulasi hanya dari transaksi Lunas', function () {
    $owner = User::factory()->owner()->create();

    Transaction::factory()->create([
        'transaction_date' => now('Asia/Jakarta')->toDateString(),
        'total_amount' => 70000,
        'payment_status' => Transaction::STATUS_LUNAS,
    ]);

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.total_amount', 70000)
            ->where('summary.paid_amount', 70000)
            ->where('summary.unpaid_amount', 0)
        );
});

it('menghitung rekapitulasi hanya dari transaksi Belum Lunas', function () {
    $owner = User::factory()->owner()->create();

    Transaction::factory()->create([
        'transaction_date' => now('Asia/Jakarta')->toDateString(),
        'total_amount' => 25000,
        'payment_status' => Transaction::STATUS_BELUM_LUNAS,
    ]);

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.total_amount', 25000)
            ->where('summary.paid_amount', 0)
            ->where('summary.unpaid_amount', 25000)
        );
});

it('menampilkan tiga nilai Rp0 bila belum ada transaksi hari ini', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.total_amount', 0)
            ->where('summary.paid_amount', 0)
            ->where('summary.unpaid_amount', 0)
            ->where('summary.transaction_count', 0)
        );
});

it('tidak menghitung transaksi dari tanggal lain', function () {
    $owner = User::factory()->owner()->create();

    Transaction::factory()->create([
        'transaction_date' => now('Asia/Jakarta')->subDay()->toDateString(),
        'total_amount' => 90000,
        'payment_status' => Transaction::STATUS_LUNAS,
    ]);

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.total_amount', 0)
            ->where('summary.paid_amount', 0)
            ->where('summary.unpaid_amount', 0)
            ->where('summary.transaction_count', 0)
        );
});

it('memakai batas hari berjalan WIB saat pergantian hari', function () {
    $owner = User::factory()->owner()->create();

    Transaction::factory()->create([
        'transaction_date' => '2026-11-18',
        'total_amount' => 40000,
        'payment_status' => Transaction::STATUS_LUNAS,
    ]);

    $this->travelTo(Carbon::parse('2026-11-18 23:59:59', 'Asia/Jakarta'));

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.date', '2026-11-18')
            ->where('summary.total_amount', 40000)
        );

    $this->travelTo(Carbon::parse('2026-11-19 00:00:01', 'Asia/Jakarta'));

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.date', '2026-11-19')
            ->where('summary.total_amount', 0)
        );
});

it('menolak akses rekapitulasi untuk pegawai', function () {
    $pegawai = User::factory()->pegawai()->create();

    $this->actingAs($pegawai)->get(route('reports.daily'))->assertForbidden();
});

it('menolak akses rekapitulasi tanpa login', function () {
    $this->get(route('reports.daily'))->assertRedirect(route('login'));
});

it('menampilkan pesan saat rekapitulasi gagal dihitung', function () {
    $owner = User::factory()->owner()->create();

    $this->mock(ReportService::class, function ($mock) {
        $mock->shouldReceive('dailySummary')
            ->once()
            ->andThrow(new RuntimeException('database tidak tersedia'));
    });

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ReportsDaily')
            ->where('summary', null)
            ->where('loadError', 'Rekapitulasi tidak dapat ditampilkan untuk sementara waktu…')
        );
});
