<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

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
        DB::table('akun')->exists();
    } catch (Throwable) {
        return response()->json([
            'status' => 'error',
            'message' => 'Koneksi basis data tidak tersedia.',
        ], 503);
    }

    return response()->json(['status' => 'ok']);
})->name('health');

Route::middleware('auth')->group(function () {
    Route::get('/beranda', [HomeController::class, 'index'])
        ->name('halaman-utama');

    Route::get('/menus', [MenuController::class, 'index'])
        ->middleware('role:Owner')
        ->name('menus.index');

    Route::post('/menus', [MenuController::class, 'store'])
        ->middleware('role:Owner')
        ->name('menus.store');

    Route::get('/menus/{menu}/edit', [MenuController::class, 'edit'])
        ->middleware('role:Owner')
        ->name('menus.edit');

    Route::put('/menus/{menu}', [MenuController::class, 'update'])
        ->middleware('role:Owner')
        ->name('menus.update');

    Route::delete('/menus/{menu}', [MenuController::class, 'destroy'])
        ->middleware('role:Owner')
        ->name('menus.destroy');

    Route::get('/orders', [OrderController::class, 'index'])
        ->middleware('role:Pegawai')
        ->name('orders.index');

    Route::get('/orders/{transaksi}', [OrderController::class, 'show'])
        ->middleware('role:Pegawai')
        ->name('orders.show');

    Route::post('/orders/preview', [OrderController::class, 'preview'])
        ->middleware('role:Pegawai')
        ->name('orders.preview');

    Route::post('/orders', [OrderController::class, 'store'])
        ->middleware('role:Pegawai')
        ->name('orders.store');

    Route::patch('/transactions/{transaksi}/table', [OrderController::class, 'updateTable'])
        ->middleware('role:Pegawai')
        ->name('orders.updateTable');

    Route::get('/payments', [PaymentController::class, 'index'])
        ->middleware('role:Pegawai')
        ->name('payments.index');

    Route::get('/payments/{idTransaksi}', [PaymentController::class, 'show'])
        ->middleware('role:Pegawai')
        ->name('payments.show');

    Route::patch('/transactions/{transaksi}/payment', [PaymentController::class, 'update'])
        ->middleware('role:Pegawai')
        ->name('payments.update');

    Route::get('/transactions', [TransactionController::class, 'index'])
        ->name('transactions.index');

    Route::get('/transactions/{transaksi}', [TransactionController::class, 'show'])
        ->name('transactions.show');

    Route::get('/reports/daily', [ReportController::class, 'daily'])
        ->middleware('role:Owner')
        ->name('reports.daily');
});
