<?php

use App\Http\Controllers\Collections\DepositController;
use App\Http\Controllers\Collections\OfficialReceiptController;
use App\Http\Controllers\Collections\RcdController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:admin,cashier,accountant'])
    ->prefix('collections')
    ->name('collections.')
    ->group(function () {
        // Official Receipts.
        Route::post('ors/{or}/cancel', [OfficialReceiptController::class, 'cancel'])->name('ors.cancel');
        Route::get('ors/{or}/print', [OfficialReceiptController::class, 'print'])->name('ors.print');
        Route::resource('ors', OfficialReceiptController::class)
            ->parameters(['ors' => 'or'])
            ->only(['index', 'create', 'store', 'show']);

        // Deposits.
        Route::post('deposits/{deposit}/finalize', [DepositController::class, 'finalize'])->name('deposits.finalize');
        Route::get('deposits/{deposit}/print', [DepositController::class, 'print'])->name('deposits.print');
        Route::resource('deposits', DepositController::class)
            ->only(['index', 'create', 'store', 'show', 'destroy']);

        // Report of Collections and Deposits.
        Route::get('rcd', [RcdController::class, 'index'])->name('rcd');
        Route::get('rcd/print', [RcdController::class, 'print'])->name('rcd.print');
    });
