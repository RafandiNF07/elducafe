<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Welcome'))->name('home');

Route::get('/health', function () {
    DB::connection()->getPdo();

    return response()->json(['status' => 'ok']);
})->name('health');
