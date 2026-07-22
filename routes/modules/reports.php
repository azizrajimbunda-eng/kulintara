<?php

use App\Http\Controllers\Reports\JournalController;
use App\Http\Controllers\Reports\LedgerController;
use App\Http\Controllers\Reports\TrialBalanceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])
    ->prefix('reports')
    ->name('reports.')
    ->group(function () {
        Route::get('trial-balance', [TrialBalanceController::class, 'index'])->name('trial-balance');
        Route::get('trial-balance/print', [TrialBalanceController::class, 'print'])->name('trial-balance.print');
        Route::get('trial-balance/csv', [TrialBalanceController::class, 'csv'])->name('trial-balance.csv');

        Route::get('journals', [JournalController::class, 'index'])->name('journals');
        Route::get('journals/print', [JournalController::class, 'print'])->name('journals.print');
        Route::get('journals/csv', [JournalController::class, 'csv'])->name('journals.csv');

        Route::get('general-ledger', [LedgerController::class, 'index'])->name('general-ledger');
        Route::get('general-ledger/print', [LedgerController::class, 'print'])->name('general-ledger.print');
        Route::get('general-ledger/csv', [LedgerController::class, 'csv'])->name('general-ledger.csv');
    });
