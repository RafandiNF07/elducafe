<?php

use Illuminate\Support\Facades\DB;

it('mengarahkan halaman awal ke login', function () {
    $this->get('/')
        ->assertRedirect(route('login'));
});

it('melaporkan status sehat saat koneksi basis data tersedia', function () {
    $this->get('/health')
        ->assertOk()
        ->assertJson(['status' => 'ok']);
});

it('melaporkan status tidak sehat saat koneksi basis data gagal', function () {
    DB::shouldReceive('connection')
        ->once()
        ->andThrow(new PDOException('Koneksi ditolak'));

    $this->get('/health')
        ->assertStatus(503)
        ->assertJson([
            'status' => 'error',
            'message' => 'Koneksi basis data tidak tersedia.',
        ]);
});
