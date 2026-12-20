<?php

use App\Models\Akun;
use App\Models\Transaksi;
use App\Services\Sistem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('menghitung total nilai, lunas, dan belum lunas untuk hari ini', function () {
    $owner = Akun::factory()->owner()->create();
    $today = now('Asia/Jakarta');

    Transaksi::factory()->create([
        'tanggal' => $today,
        'totalHarga' => 40000,
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
    ]);
    Transaksi::factory()->create([
        'tanggal' => $today,
        'totalHarga' => 25000,
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
    ]);
    Transaksi::factory()->create([
        'tanggal' => $today,
        'totalHarga' => 30000,
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
    ]);

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('HalamanRekapPendapatan')
            ->where('summary.date', $today->toDateString())
            ->where('summary.total_amount', '95000.00')
            ->where('summary.paid_amount', '70000.00')
            ->where('summary.unpaid_amount', '25000.00')
            ->where('summary.transaction_count', 3)
            ->has('transactions', 3)
        );
});

it('menghitung rekapitulasi hanya dari transaksi Lunas', function () {
    $owner = Akun::factory()->owner()->create();

    Transaksi::factory()->create([
        'tanggal' => now('Asia/Jakarta'),
        'totalHarga' => 70000,
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
    ]);

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.total_amount', '70000.00')
            ->where('summary.paid_amount', '70000.00')
            ->where('summary.unpaid_amount', '0.00')
        );
});

it('menghitung rekapitulasi hanya dari transaksi Belum Lunas', function () {
    $owner = Akun::factory()->owner()->create();

    Transaksi::factory()->create([
        'tanggal' => now('Asia/Jakarta'),
        'totalHarga' => 25000,
        'statusPembayaran' => Transaksi::STATUS_BELUM_LUNAS,
    ]);

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.total_amount', '25000.00')
            ->where('summary.paid_amount', '0.00')
            ->where('summary.unpaid_amount', '25000.00')
        );
});

it('menampilkan tiga nilai Rp0 bila belum ada transaksi hari ini', function () {
    $owner = Akun::factory()->owner()->create();

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.total_amount', '0.00')
            ->where('summary.paid_amount', '0.00')
            ->where('summary.unpaid_amount', '0.00')
            ->where('summary.transaction_count', 0)
        );
});

it('tidak menghitung transaksi dari tanggal lain', function () {
    $owner = Akun::factory()->owner()->create();

    Transaksi::factory()->create([
        'tanggal' => now('Asia/Jakarta')->subDay(),
        'totalHarga' => 90000,
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
    ]);

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.total_amount', '0.00')
            ->where('summary.paid_amount', '0.00')
            ->where('summary.unpaid_amount', '0.00')
            ->where('summary.transaction_count', 0)
        );
});

it('memakai batas hari berjalan WIB saat pergantian hari', function () {
    $owner = Akun::factory()->owner()->create();

    Transaksi::factory()->create([
        'tanggal' => '2026-11-18',
        'totalHarga' => 40000,
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
    ]);

    $this->travelTo(Carbon::parse('2026-11-18 23:59:59', 'Asia/Jakarta'));

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.date', '2026-11-18')
            ->where('summary.total_amount', '40000.00')
        );

    $this->travelTo(Carbon::parse('2026-11-19 00:00:01', 'Asia/Jakarta'));

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.date', '2026-11-19')
            ->where('summary.total_amount', '0.00')
        );
});

it('menolak akses rekapitulasi untuk pegawai', function () {
    $pegawai = Akun::factory()->pegawai()->create();

    $this->actingAs($pegawai)->get(route('reports.daily'))->assertForbidden();
});

it('menolak akses rekapitulasi tanpa login', function () {
    $this->get(route('reports.daily'))->assertRedirect(route('login'));
});

it('menampilkan pesan saat data rekapitulasi gagal diambil', function () {
    $owner = Akun::factory()->owner()->create();

    $failed = false;
    DB::beforeExecuting(function (string $query) use (&$failed): void {
        if (! $failed && str_contains($query, 'from "transaksi"')) {
            $failed = true;

            throw new RuntimeException('database tidak tersedia');
        }
    });

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('HalamanRekapPendapatan')
            ->where('summary', null)
            ->where('loadError', 'Rekapitulasi pendapatan gagal diambil. Silakan coba lagi.')
        );
});

it('menampilkan pesan saat perhitungan rekapitulasi gagal melalui Sistem::hitungTotalPendapatan (SD-30)', function () {
    $owner = Akun::factory()->owner()->create();
    Transaksi::factory()->create([
        'tanggal' => now('Asia/Jakarta'),
        'totalHarga' => 40000,
        'statusPembayaran' => Transaksi::STATUS_LUNAS,
        'idAkun' => $owner->idAkun,
    ]);

    $this->partialMock(Sistem::class, function ($mock) {
        $mock->shouldReceive('hitungTotalPendapatan')
            ->once()
            ->andThrow(new RuntimeException('perhitungan gagal'));
    });

    $this->actingAs($owner)
        ->get(route('reports.daily'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('HalamanRekapPendapatan')
            ->where('summary', null)
            ->where('loadError', 'Perhitungan rekapitulasi gagal dilakukan. Silakan coba lagi.')
        );
});
