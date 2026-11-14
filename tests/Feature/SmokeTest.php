<?php

use Inertia\Testing\AssertableInertia as Assert;

it('merender halaman awal dengan Inertia', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Welcome'));
});

it('melaporkan status sehat saat koneksi basis data tersedia', function () {
    $this->get('/health')
        ->assertOk()
        ->assertJson(['status' => 'ok']);
});
