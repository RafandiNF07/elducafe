<?php

use App\Models\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

it('menggunakan driver argon2id dari konfigurasi', function () {
    expect(config('hashing.driver'))->toBe('argon2id');
});

it('membuat hash argon2id yang dapat diverifikasi', function () {
    $hash = Hash::make('rahasia');

    expect($hash)->toStartWith('$argon2id$')
        ->and(Hash::check('rahasia', $hash))->toBeTrue();
});

it('menyimpan password akun sebagai hash argon2id', function () {
    $akun = Akun::factory()->create(['password' => 'rahasia']);

    $stored = DB::table('akun')->where('idAkun', $akun->idAkun)->value('password');

    expect($stored)->toStartWith('$argon2id$')
        ->and($stored)->not->toBe('rahasia')
        ->and(Hash::check('rahasia', $stored))->toBeTrue();
});

it('membuat password akun seeder sebagai hash argon2id', function () {
    $this->seed();

    $ownerPassword = DB::table('akun')->where('username', 'owner')->value('password');
    $pegawaiPassword = DB::table('akun')->where('username', 'pegawai')->value('password');

    expect($ownerPassword)->toStartWith('$argon2id$')
        ->and($pegawaiPassword)->toStartWith('$argon2id$')
        ->and(Hash::check('Owner#Eldu2026!', $ownerPassword))->toBeTrue()
        ->and(Hash::check('Pegawai#Eldu2026!', $pegawaiPassword))->toBeTrue();
});
