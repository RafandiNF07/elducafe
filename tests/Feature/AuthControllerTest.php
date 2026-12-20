<?php

use App\Models\Akun;
use App\Services\Sistem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;

it('merender halaman login tanpa prop role', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('HalamanLogin')
            ->where('auth.user', null)
            ->missing('role'));
});

it('mengarahkan owner ke halaman utama setelah login berhasil', function () {
    $akun = Akun::factory()->owner()->create([
        'username' => 'owner',
        'password' => 'password-rahasia',
    ]);
    $previousSessionId = $this->app['session']->getId();

    $response = $this->post(route('login.attempt'), [
        'username' => ' owner ',
        'password' => 'password-rahasia',
    ]);

    $response->assertStatus(303)->assertRedirectToRoute('halaman-utama');
    $response->assertSessionHas('success', "Selamat datang, {$akun->username}.");
    $this->assertAuthenticatedAs($akun);
    expect($this->app['session']->getId())->not->toBe($previousSessionId);
});

it('mengarahkan pegawai ke halaman utama setelah login berhasil', function () {
    $akun = Akun::factory()->pegawai()->create([
        'username' => 'pegawai',
        'password' => 'password-rahasia',
    ]);

    $response = $this->post(route('login.attempt'), [
        'username' => 'pegawai',
        'password' => 'password-rahasia',
    ]);

    $response->assertStatus(303)->assertRedirectToRoute('halaman-utama');
    $response->assertSessionHas('success', 'Selamat datang, pegawai.');
    $this->assertAuthenticatedAs($akun);
    expect($this->app['auth']->id())->toBe($akun->idAkun);
});

it('menolak login dengan field wajib yang kosong melalui Sistem::periksaKelengkapanData', function () {
    $this->partialMock(Sistem::class, function ($mock) {
        $mock->shouldReceive('login')->once()->passthru();
        $mock->shouldReceive('periksaKelengkapanData')->once()->passthru();
    });

    $response = $this->from(route('login'))->post(route('login.attempt'), []);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'username' => 'Username wajib diisi.',
            'password' => 'Password wajib diisi.',
        ]);
    $this->assertGuest();
});

it('menampilkan pesan umum saat kredensial salah', function (array $payload) {
    Akun::factory()->owner()->create([
        'username' => 'owner',
        'password' => 'password-rahasia',
    ]);
    RateLimiter::clear('login:127.0.0.1|owner');
    RateLimiter::clear('login:127.0.0.1|bukan-akun');

    $response = $this->from(route('login'))->post(route('login.attempt'), $payload);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors(['username' => 'Username atau password salah.']);
    $this->assertGuest();
})->with([
    'password salah' => [[
        'username' => 'owner',
        'password' => 'password-salah',
    ]],
    'username tidak terdaftar' => [[
        'username' => 'bukan-akun',
        'password' => 'password-rahasia',
    ]],
]);

it('menolak login setelah lima percobaan dalam satu menit', function () {
    Akun::factory()->owner()->create([
        'username' => 'owner',
        'password' => 'password-rahasia',
    ]);
    RateLimiter::clear('login:127.0.0.1|owner');

    foreach (range(1, 5) as $_attempt) {
        $this->post(route('login.attempt'), [
            'username' => 'owner',
            'password' => 'password-salah',
        ]);
    }

    $response = $this->from(route('login'))->post(route('login.attempt'), [
        'username' => 'owner',
        'password' => 'password-rahasia',
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'username' => 'Terlalu banyak percobaan. Coba lagi dalam 1 menit.',
        ])
        ->assertHeader('Retry-After');
    $this->assertGuest();
});

it('menampilkan pesan gangguan saat penyimpanan login gagal', function () {
    Akun::factory()->owner()->create([
        'username' => 'owner',
        'password' => 'password-rahasia',
    ]);
    RateLimiter::shouldReceive('tooManyAttempts')->once()->andThrow(new RuntimeException('cache down'));

    $response = $this->from(route('login'))->post(route('login.attempt'), [
        'username' => 'owner',
        'password' => 'password-rahasia',
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'username' => 'Proses login tidak dapat dilakukan untuk sementara waktu…',
        ]);
});

it('menangani gangguan basis data saat pemeriksaan akun melalui Sistem::login (SD-05)', function () {
    Akun::factory()->owner()->create([
        'username' => 'owner',
        'password' => 'password-rahasia',
    ]);
    RateLimiter::clear('login:127.0.0.1|owner');

    $failed = false;
    DB::beforeExecuting(function (string $query) use (&$failed): void {
        if (! $failed && str_contains($query, 'from "akun"')) {
            $failed = true;

            throw new RuntimeException('database down');
        }
    });

    $response = $this->from(route('login'))->post(route('login.attempt'), [
        'username' => 'owner',
        'password' => 'password-rahasia',
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'username' => 'Proses login tidak dapat dilakukan untuk sementara waktu…',
        ]);
    $this->assertGuest();
});

it('mengarahkan pengguna login yang membuka login ke halaman utama', function () {
    $owner = Akun::factory()->owner()->create();
    $pegawai = Akun::factory()->pegawai()->create();

    $this->actingAs($owner)->get(route('login'))->assertRedirect(route('halaman-utama'));
    $this->actingAs($pegawai)->get(route('login'))->assertRedirect(route('halaman-utama'));
});

it('menampilkan halaman utama untuk owner dan pegawai', function (string $role) {
    $akun = Akun::factory()->{$role}()->create();

    $this->actingAs($akun)
        ->get(route('halaman-utama'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('HalamanUtama'));
})->with(['owner', 'pegawai']);

it('mengharuskan login untuk halaman yang dilindungi', function (string $routeName) {
    $this->get(route($routeName))
        ->assertRedirect(route('login'));
})->with([
    'halaman utama' => 'halaman-utama',
    'menu' => 'menus.index',
    'pemesanan' => 'orders.index',
    'pembayaran' => 'payments.index',
    'rekapitulasi' => 'reports.daily',
    'riwayat' => 'transactions.index',
]);

it('memberi status forbidden saat role mengakses halaman lintas role', function (string $peran, string $routeName) {
    $akun = Akun::factory()->state(['peran' => $peran])->create();

    $this->actingAs($akun)->get(route($routeName))->assertForbidden();
})->with([
    'owner membuka pesanan' => [Akun::PERAN_OWNER, 'orders.index'],
    'owner membuka pembayaran' => [Akun::PERAN_OWNER, 'payments.index'],
    'pegawai membuka menu' => [Akun::PERAN_PEGAWAI, 'menus.index'],
    'pegawai membuka rekapitulasi' => [Akun::PERAN_PEGAWAI, 'reports.daily'],
]);

it('mengizinkan akses halaman sesuai role', function (string $peran, string $role, string $routeName, string $component) {
    $akun = Akun::factory()->state(['peran' => $peran])->create();

    $this->actingAs($akun)->get(route($routeName))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('auth.user.role', $role));
})->with([
    'owner membuka menu' => [Akun::PERAN_OWNER, 'owner', 'menus.index', 'HalamanKelolaMenu'],
    'owner membuka rekapitulasi' => [Akun::PERAN_OWNER, 'owner', 'reports.daily', 'HalamanRekapPendapatan'],
    'pegawai membuka pesanan' => [Akun::PERAN_PEGAWAI, 'pegawai', 'orders.index', 'HalamanPemesanan'],
    'pegawai membuka pembayaran' => [Akun::PERAN_PEGAWAI, 'pegawai', 'payments.index', 'HalamanStatusPembayaran'],
]);

it('menghapus autentikasi dan sesi saat logout', function () {
    $akun = Akun::factory()->pegawai()->create();
    $this->actingAs($akun)->withSession(['contoh' => 'nilai']);

    $response = $this->post(route('logout'));

    $response->assertRedirect(route('login'))
        ->assertSessionHas('success', 'Anda telah keluar.');
    $this->assertGuest();
    expect($this->app['session']->get('contoh'))->toBeNull();
});
