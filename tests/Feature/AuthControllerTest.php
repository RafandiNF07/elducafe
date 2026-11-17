<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;

it('merender halaman login dengan role pegawai sebagai default', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Login')
            ->where('role', User::ROLE_PEGAWAI)
            ->where('auth.user', null));
});

it('memilih role owner dari query login', function () {
    $this->get(route('login', ['role' => User::ROLE_OWNER]))
        ->assertInertia(fn (Assert $page) => $page->where('role', User::ROLE_OWNER));
});

it('mengarahkan owner ke rekapitulasi setelah login berhasil', function () {
    $user = User::factory()->owner()->create([
        'username' => 'owner',
        'password' => 'password-rahasia',
    ]);
    $previousSessionId = $this->app['session']->getId();

    $response = $this->post(route('login.attempt'), [
        'role' => User::ROLE_OWNER,
        'username' => ' owner ',
        'password' => 'password-rahasia',
    ]);

    $response->assertStatus(303)->assertRedirectToRoute('reports.daily');
    $response->assertSessionHas('success', "Selamat datang, {$user->name}.");
    $this->assertAuthenticatedAs($user);
    expect($this->app['session']->getId())->not->toBe($previousSessionId);
});

it('mengarahkan pegawai ke pemesanan setelah login berhasil', function () {
    $user = User::factory()->pegawai()->create([
        'username' => 'pegawai',
        'password' => 'password-rahasia',
    ]);

    $response = $this->post(route('login.attempt'), [
        'role' => User::ROLE_PEGAWAI,
        'username' => 'pegawai',
        'password' => 'password-rahasia',
        'remember' => true,
    ]);

    $response->assertStatus(303)->assertRedirectToRoute('orders.index');
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->remember_token)->not->toBeNull();
});

it('menolak login dengan field wajib yang kosong', function () {
    $response = $this->from(route('login'))->post(route('login.attempt'), []);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'role' => 'Pilih role terlebih dahulu.',
            'username' => 'Username wajib diisi.',
            'password' => 'Password wajib diisi.',
        ]);
    $this->assertGuest();
});

it('menolak role yang tidak valid', function () {
    $response = $this->from(route('login'))->post(route('login.attempt'), [
        'role' => 'admin',
        'username' => 'owner',
        'password' => 'password',
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors(['role' => 'Role tidak valid.']);
});

it('menampilkan pesan umum saat kredensial atau role salah', function (array $payload) {
    User::factory()->owner()->create([
        'username' => 'owner',
        'password' => 'password-rahasia',
    ]);
    RateLimiter::clear('login:127.0.0.1|owner');

    $response = $this->from(route('login'))->post(route('login.attempt'), $payload);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors(['username' => 'Username atau password salah.']);
    $this->assertGuest();
})->with([
    'password salah' => [[
        'role' => User::ROLE_OWNER,
        'username' => 'owner',
        'password' => 'password-salah',
    ]],
    'tab role salah' => [[
        'role' => User::ROLE_PEGAWAI,
        'username' => 'owner',
        'password' => 'password-rahasia',
    ]],
]);

it('menolak login setelah lima percobaan dalam satu menit', function () {
    User::factory()->owner()->create([
        'username' => 'owner',
        'password' => 'password-rahasia',
    ]);
    RateLimiter::clear('login:127.0.0.1|owner');

    foreach (range(1, 5) as $_attempt) {
        $this->post(route('login.attempt'), [
            'role' => User::ROLE_OWNER,
            'username' => 'owner',
            'password' => 'password-salah',
        ]);
    }

    $response = $this->from(route('login'))->post(route('login.attempt'), [
        'role' => User::ROLE_OWNER,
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
    User::factory()->owner()->create([
        'username' => 'owner',
        'password' => 'password-rahasia',
    ]);
    RateLimiter::shouldReceive('tooManyAttempts')->once()->andThrow(new RuntimeException('cache down'));

    $response = $this->from(route('login'))->post(route('login.attempt'), [
        'role' => User::ROLE_OWNER,
        'username' => 'owner',
        'password' => 'password-rahasia',
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'username' => 'Proses login tidak dapat dilakukan untuk sementara waktu…',
        ]);
});

it('mengarahkan pengguna login yang membuka login ke halaman role-nya', function () {
    $owner = User::factory()->owner()->create();
    $pegawai = User::factory()->pegawai()->create();

    $this->actingAs($owner)->get(route('login'))->assertRedirect(route('reports.daily'));
    $this->actingAs($pegawai)->get(route('login'))->assertRedirect(route('orders.index'));
});

it('mengharuskan login untuk halaman yang dilindungi', function (string $routeName) {
    $this->get(route($routeName))
        ->assertRedirect(route('login'));
})->with([
    'menu' => 'menus.index',
    'pemesanan' => 'orders.index',
    'rekapitulasi' => 'reports.daily',
]);

it('memberi status forbidden saat role mengakses halaman lintas role', function (string $role, string $routeName) {
    $user = User::factory()->state(['role' => $role])->create();

    $this->actingAs($user)->get(route($routeName))->assertForbidden();
})->with([
    'owner membuka pesanan' => [User::ROLE_OWNER, 'orders.index'],
    'pegawai membuka menu' => [User::ROLE_PEGAWAI, 'menus.index'],
    'pegawai membuka rekapitulasi' => [User::ROLE_PEGAWAI, 'reports.daily'],
]);

it('mengizinkan akses halaman sesuai role', function (string $role, string $routeName, string $component) {
    $user = User::factory()->state(['role' => $role])->create();

    $this->actingAs($user)->get(route($routeName))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('auth.user.role', $role));
})->with([
    'owner membuka menu' => [User::ROLE_OWNER, 'menus.index', 'Menus'],
    'owner membuka rekapitulasi' => [User::ROLE_OWNER, 'reports.daily', 'ReportsDaily'],
    'pegawai membuka pesanan' => [User::ROLE_PEGAWAI, 'orders.index', 'Orders'],
]);

it('menghapus autentikasi dan sesi saat logout', function () {
    $user = User::factory()->pegawai()->create();
    $this->actingAs($user)->withSession(['contoh' => 'nilai']);

    $response = $this->post(route('logout'));

    $response->assertRedirect(route('login'))
        ->assertSessionHas('success', 'Anda telah keluar.');
    $this->assertGuest();
    expect($this->app['session']->get('contoh'))->toBeNull();
});
