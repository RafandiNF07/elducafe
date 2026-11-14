<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Welcome'))->name('home');

Route::get('/health', function () {
    try {
        DB::connection()->getPdo();
        DB::table('users')->exists();
    } catch (Throwable) {
        return response()->json([
            'status' => 'error',
            'message' => 'Koneksi basis data tidak tersedia.',
        ], 503);
    }

    return response()->json(['status' => 'ok']);
})->name('health');
