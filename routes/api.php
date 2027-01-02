<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConsentController;
use App\Http\Controllers\Api\CurrentUserController;
use App\Http\Controllers\Api\TransactionConfirmationController;
use App\Http\Controllers\Api\TransactionIntakeController;
use App\Http\Controllers\Api\TransactionLedgerController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/auth/google', [AuthController::class, 'google'])
        ->middleware('throttle:10,1')
        ->name('api.v1.auth.google');
    Route::get('/consent/text', [ConsentController::class, 'text'])
        ->name('api.v1.consent.text');

    Route::middleware('pengguna.session')->group(function (): void {
        Route::get('/me', [CurrentUserController::class, 'show'])
            ->name('api.v1.me.show');
        Route::patch('/me', [CurrentUserController::class, 'update'])
            ->name('api.v1.me.update');
        Route::delete('/akun', [AccountController::class, 'destroy'])
            ->name('api.v1.akun.destroy');

        Route::get('/consent', [ConsentController::class, 'show'])
            ->name('api.v1.consent.show');
        Route::post('/consent', [ConsentController::class, 'store'])
            ->name('api.v1.consent.store');
        Route::post('/consent/withdraw', [ConsentController::class, 'withdraw'])
            ->name('api.v1.consent.withdraw');

        Route::post('/auth/logout', [AuthController::class, 'logout'])
            ->name('api.v1.auth.logout');
        Route::post('/auth/logout-all', [AuthController::class, 'logoutAll'])
            ->name('api.v1.auth.logout-all');

        Route::middleware('pengguna.consent')->group(function (): void {
            Route::post('/input', TransactionIntakeController::class)->name('api.v1.input.store');

            Route::get('/transaksi', [TransactionLedgerController::class, 'index'])
                ->name('api.v1.transaksi.index');
            Route::get('/dashboard/ringkasan', [TransactionLedgerController::class, 'summary'])
                ->name('api.v1.dashboard.ringkasan');

            Route::patch('/transaksi/{transaksi}', [TransactionConfirmationController::class, 'update'])
                ->name('api.v1.transaksi.update');
            Route::post('/transaksi/{transaksi}/simpan', [TransactionConfirmationController::class, 'save'])
                ->name('api.v1.transaksi.save');
            Route::post('/transaksi/{transaksi}/batal', [TransactionConfirmationController::class, 'cancel'])
                ->name('api.v1.transaksi.cancel');
        });
    });
});
