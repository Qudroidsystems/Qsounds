<?php

/*
|--------------------------------------------------------------------------
| App API — version 1
|--------------------------------------------------------------------------
| Loaded from routes/api.php under the /api/v1 prefix and the "api.v1."
| route-name prefix. Authentication: Laravel Sanctum bearer tokens
| (Authorization: Bearer <token>), issued by register, login and reset.
|
| Every JSON response has the same envelope — see
| App\Http\Controllers\Api\V1\Concerns\RespondsWithApi.
*/

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\JobController;
use App\Http\Controllers\Api\V1\NotificationController;
use Illuminate\Support\Facades\Route;

// ── Public ──────────────────────────────────────────────────────────────
Route::get('health', fn () => response()->json([
    'success' => true,
    'data'    => ['app' => config('app.name'), 'api' => 'v1', 'time' => now()->toIso8601String()],
]))->name('health');

Route::prefix('auth')->name('auth.')->middleware('throttle:auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->name('register');
    Route::post('login', [AuthController::class, 'login'])->name('login');
    Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->name('forgot');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->name('reset');
});

// ── Signed in ───────────────────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'api.active', 'throttle:api'])->group(function () {

    Route::prefix('auth')->name('auth.')->group(function () {
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::patch('me', [AuthController::class, 'updateProfile'])->name('profile');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('logout-all', [AuthController::class, 'logoutAll'])->name('logout-all');
        Route::put('password', [AuthController::class, 'changePassword'])->name('password');
    });

    Route::post('devices', [DeviceController::class, 'store'])->name('devices.store');
    Route::delete('devices', [DeviceController::class, 'destroy'])->name('devices.destroy');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // Background jobs (stem separation, beat detection…): list and progress.
    Route::get('jobs', [JobController::class, 'index'])->name('jobs.index');
    Route::get('jobs/{jobId}', [JobController::class, 'show'])->name('jobs.show');

    // Coming next: separations, sync, grooves, kits, payments.
});
