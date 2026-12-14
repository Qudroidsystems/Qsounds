<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GrooveController;
use App\Http\Controllers\Admin\SeparationController;
use App\Http\Controllers\Admin\UserController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
 * The admin dashboard at /admin, for accounts with the admin role only (others get 403).
 * Make someone an admin with: php artisan qsounds:admin you@example.com
 */
Route::middleware(['auth', 'role:' . User::ROLE_ADMIN . ',web'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::post('users/{user}/disable', [UserController::class, 'disable'])->name('users.disable');
    Route::post('users/{user}/enable', [UserController::class, 'enable'])->name('users.enable');
    Route::post('users/{user}/admin', [UserController::class, 'admin'])->name('users.admin');
    Route::post('users/{user}/temporary-password', [UserController::class, 'temporaryPassword'])->name('users.temporary-password');
    Route::post('users/{user}/sign-out', [UserController::class, 'signOutEverywhere'])->name('users.sign-out');

    Route::get('grooves', [GrooveController::class, 'index'])->name('grooves.index');
    Route::get('grooves/new', [GrooveController::class, 'create'])->name('grooves.create');
    Route::post('grooves', [GrooveController::class, 'store'])->name('grooves.store');
    Route::get('grooves/{groove}/edit', [GrooveController::class, 'edit'])->name('grooves.edit');
    Route::put('grooves/{groove}', [GrooveController::class, 'update'])->name('grooves.update');
    Route::delete('grooves/{groove}', [GrooveController::class, 'destroy'])->name('grooves.destroy');

    Route::get('separations', [SeparationController::class, 'index'])->name('separations.index');
    Route::post('separations/{separation}/retry', [SeparationController::class, 'retry'])->name('separations.retry');
    Route::delete('separations/{separation}', [SeparationController::class, 'destroy'])->name('separations.destroy');
});
