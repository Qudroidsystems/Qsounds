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

use App\Http\Controllers\Api\V1\Admin\GrooveAdminController;
use App\Http\Controllers\Api\V1\AiController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\GrooveController;
use App\Http\Controllers\Api\V1\JobController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\SeparationController;
use App\Http\Controllers\Api\V1\SyncController;
use Illuminate\Support\Facades\Route;

// ── Public ──────────────────────────────────────────────────────────────
Route::get('health', fn () => response()->json([
    'success' => true,
    'data'    => [
        'app'  => config('app.name'),
        'api'  => 'v1',
        'time' => now()->toIso8601String(),
        // Whether songs can be split into stems here; if not, the apps split them on the device.
        'separation' => app(\App\Services\Audio\ServerAudio::class)->canSeparate(),
    ],
]))->name('health');

// What this server can do (stem separation: tools, worker, and why not).
Route::get('capabilities', fn () => response()->json([
    'success' => true,
    'data'    => ['audio' => app(\App\Services\Audio\ServerAudio::class)->status()],
]))->middleware('throttle:60,1')->name('capabilities');

Route::prefix('auth')->name('auth.')->middleware('throttle:auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->name('register');
    Route::post('login', [AuthController::class, 'login'])->name('login');
    Route::post('social', [AuthController::class, 'social'])->name('social'); // Google / Apple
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

    // Offline-first sync of the user's own patterns.
    Route::post('sync/patterns', [SyncController::class, 'patterns'])->name('sync.patterns');

    // The groove library.
    Route::get('grooves', [GrooveController::class, 'index'])->name('grooves.index');
    Route::get('grooves/{groove}', [GrooveController::class, 'show'])->name('grooves.show');

    // Admin: managing the groove library.
    Route::prefix('admin')->name('admin.')->middleware('role:' . \App\Models\User::ROLE_ADMIN)->group(function () {
        Route::get('grooves', [GrooveAdminController::class, 'index'])->name('grooves.index');
        Route::post('grooves', [GrooveAdminController::class, 'store'])->name('grooves.store');
        Route::put('grooves/{groove}', [GrooveAdminController::class, 'update'])->name('grooves.update');
        Route::delete('grooves/{groove}', [GrooveAdminController::class, 'destroy'])->name('grooves.destroy');
    });

    // Stem separation: upload a song, follow the progress, download the stems.
    Route::get('separations', [SeparationController::class, 'index'])->name('separations.index');
    Route::post('separations', [SeparationController::class, 'store'])->middleware('throttle:10,60')->name('separations.store');
    Route::get('separations/{separation}', [SeparationController::class, 'show'])->name('separations.show');
    Route::get('separations/{separation}/stems/{name}', [SeparationController::class, 'stem'])->name('separations.stem');
    // Stems split on the player's own computer, kept in the cloud: create, upload each stem, finish.
    Route::post('separations/device', [SeparationController::class, 'storeFromDevice'])->middleware('throttle:30,60')->name('separations.device');
    Route::put('separations/{separation}/stems/{name}', [SeparationController::class, 'uploadStem'])->middleware('throttle:60,60')->name('separations.stem.upload');
    Route::post('separations/{separation}/finish', [SeparationController::class, 'finish'])->name('separations.finish');
    Route::delete('separations/{separation}', [SeparationController::class, 'destroy'])->name('separations.destroy');

    // AI: groove from a description, practice coach from a timing report.
    Route::middleware('throttle:30,60')->prefix('ai')->name('ai.')->group(function () {
        Route::post('groove', [AiController::class, 'groove'])->name('groove');
        Route::post('coach', [AiController::class, 'coach'])->name('coach');
    });

    // Coming next: payments (separation credits, subscriptions).
});
