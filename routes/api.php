<?php

use App\Http\Controllers\Api\TransactionConfirmationController;
use App\Http\Controllers\Api\TransactionIntakeController;
use Illuminate\Support\Facades\Route;

Route::middleware('pengguna.session')->prefix('v1')->group(function (): void {
    Route::post('/input', TransactionIntakeController::class)->name('api.v1.input.store');

    Route::patch('/transaksi/{transaksi}', [TransactionConfirmationController::class, 'update'])
        ->name('api.v1.transaksi.update');
    Route::post('/transaksi/{transaksi}/simpan', [TransactionConfirmationController::class, 'save'])
        ->name('api.v1.transaksi.save');
    Route::post('/transaksi/{transaksi}/batal', [TransactionConfirmationController::class, 'cancel'])
        ->name('api.v1.transaksi.cancel');
});
