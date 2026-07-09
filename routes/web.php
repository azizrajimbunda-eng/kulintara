<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])->name('dashboard');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
require __DIR__.'/modules/gl.php';
require __DIR__.'/modules/disbursements.php';
require __DIR__.'/modules/collections.php';
require __DIR__.'/modules/reports.php';
require __DIR__.'/modules/admin.php';
