<?php

use App\Http\Controllers\Disbursements\DvController;
use App\Http\Controllers\Disbursements\OrsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])
    ->prefix('disbursements')
    ->name('disbursements.')
    ->group(function () {
        // ORS — Obligation Request and Status.
        Route::middleware('role:admin,accountant,budget_officer')->group(function () {
            Route::post('ors/{ors}/obligate', [OrsController::class, 'obligate'])->name('ors.obligate');
            Route::post('ors/{ors}/cancel', [OrsController::class, 'cancel'])->name('ors.cancel');
            Route::get('ors/{ors}/print', [OrsController::class, 'print'])->name('ors.print');
            Route::resource('ors', OrsController::class)->parameters(['ors' => 'ors']);
        });

        // DV — read + payment recording include the cashier.
        Route::middleware('role:admin,accountant,cashier')->group(function () {
            Route::get('dvs', [DvController::class, 'index'])->name('dvs.index');
            Route::post('dvs/{dv}/pay', [DvController::class, 'pay'])->name('dvs.pay');
            Route::get('dvs/{dv}/print', [DvController::class, 'print'])->name('dvs.print');
        });

        // DV lifecycle (create/certify/approve/cancel) — accountant and admin only.
        Route::middleware('role:admin,accountant')->group(function () {
            Route::get('dvs/create', [DvController::class, 'create'])->name('dvs.create');
            Route::post('dvs', [DvController::class, 'store'])->name('dvs.store');
            Route::get('dvs/{dv}/edit', [DvController::class, 'edit'])->name('dvs.edit');
            Route::put('dvs/{dv}', [DvController::class, 'update'])->name('dvs.update');
            Route::delete('dvs/{dv}', [DvController::class, 'destroy'])->name('dvs.destroy');
            Route::post('dvs/{dv}/submit', [DvController::class, 'submit'])->name('dvs.submit');
            Route::post('dvs/{dv}/approve', [DvController::class, 'approve'])->name('dvs.approve');
            Route::post('dvs/{dv}/cancel', [DvController::class, 'cancel'])->name('dvs.cancel');
        });

        // Keep the wildcard show route last so /dvs/create wins.
        Route::middleware('role:admin,accountant,cashier')->group(function () {
            Route::get('dvs/{dv}', [DvController::class, 'show'])->name('dvs.show');
        });
    });
