<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::redirect('/', '/login')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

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

Route::middleware('auth')->group(function () {
    Route::get('/menus', [MenuController::class, 'index'])
        ->middleware('role:owner')
        ->name('menus.index');

    Route::post('/menus', [MenuController::class, 'store'])
        ->middleware('role:owner')
        ->name('menus.store');

    Route::get('/menus/{menu}/edit', [MenuController::class, 'edit'])
        ->middleware('role:owner')
        ->name('menus.edit');

    Route::put('/menus/{menu}', [MenuController::class, 'update'])
        ->middleware('role:owner')
        ->name('menus.update');

    Route::delete('/menus/{menu}', [MenuController::class, 'destroy'])
        ->middleware('role:owner')
        ->name('menus.destroy');

    Route::get('/orders', [OrderController::class, 'index'])
        ->middleware('role:pegawai')
        ->name('orders.index');

    Route::post('/orders', [OrderController::class, 'store'])
        ->middleware('role:pegawai')
        ->name('orders.store');

    Route::patch('/transactions/{transaction}/table', [OrderController::class, 'updateTable'])
        ->middleware('role:pegawai')
        ->name('orders.updateTable');

    Route::get('/reports/daily', fn () => Inertia::render('ReportsDaily'))
        ->middleware('role:owner')
        ->name('reports.daily');
});
