<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AgencyController;
use App\Http\Controllers\Admin\BankAccountController;
use App\Http\Controllers\Admin\PayeeController;
use App\Http\Controllers\Admin\PeriodController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('agency', [AgencyController::class, 'edit'])->name('agency');
        Route::put('agency', [AgencyController::class, 'update'])->name('agency.update');

        Route::resource('users', UserController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

        Route::post('users/{user}/restore', [UserController::class, 'restore'])
            ->withTrashed()
            ->name('users.restore');

        Route::resource('accounts', AccountController::class)
            ->only(['index', 'create', 'store', 'edit', 'update']);

        Route::resource('bank-accounts', BankAccountController::class)
            ->only(['index', 'create', 'store', 'edit', 'update']);

        Route::resource('payees', PayeeController::class)
            ->only(['index', 'create', 'store', 'edit', 'update']);

        Route::get('periods', [PeriodController::class, 'index'])->name('periods');
        Route::post('periods', [PeriodController::class, 'toggle'])->name('periods.toggle');
    });
