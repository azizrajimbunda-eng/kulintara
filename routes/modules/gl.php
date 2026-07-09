<?php

use App\Http\Controllers\GL\JevController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:admin,accountant'])
    ->prefix('gl')
    ->name('gl.')
    ->group(function () {
        Route::get('jevs', [JevController::class, 'index'])->name('jevs.index');
        Route::get('jevs/create', [JevController::class, 'create'])->name('jevs.create');
        Route::post('jevs', [JevController::class, 'store'])->name('jevs.store');
        Route::get('jevs/{jev}', [JevController::class, 'show'])->name('jevs.show');
        Route::get('jevs/{jev}/edit', [JevController::class, 'edit'])->name('jevs.edit');
        Route::put('jevs/{jev}', [JevController::class, 'update'])->name('jevs.update');
        Route::delete('jevs/{jev}', [JevController::class, 'destroy'])->name('jevs.destroy');
        Route::post('jevs/{jev}/post', [JevController::class, 'post'])->name('jevs.post');
        Route::post('jevs/{jev}/reverse', [JevController::class, 'reverse'])->name('jevs.reverse');
        Route::get('jevs/{jev}/print', [JevController::class, 'print'])->name('jevs.print');
    });
