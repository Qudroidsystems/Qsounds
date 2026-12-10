<?php

use App\Http\Controllers\Site\AccountController;
use App\Http\Controllers\Site\AuthController;
use App\Http\Controllers\Site\SiteController;
use Illuminate\Support\Facades\Route;

/*
 * The Qsounds website, at the root of the domain: public pages, and the user's own account
 * (the same accounts the apps sign in to). The apps use the API under /api/v1.
 */
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/features', fn () => redirect()->to(route('home') . '#features'))->name('features');
Route::get('/pricing', [SiteController::class, 'pricing'])->name('pricing');
Route::get('/downloads', [SiteController::class, 'downloads'])->name('downloads');
Route::get('/changelog', [SiteController::class, 'changelog'])->name('changelog');
Route::get('/grooves', [SiteController::class, 'grooves'])->name('grooves');
Route::get('/help', [SiteController::class, 'help'])->name('help');
Route::get('/contact', [SiteController::class, 'contact'])->name('contact');
Route::post('/contact', [SiteController::class, 'sendContact'])->middleware('throttle:5,10')->name('contact.send');
Route::get('/privacy', [SiteController::class, 'privacy'])->name('privacy');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendCode'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::put('/account/password', [AccountController::class, 'password'])->name('account.password');
    Route::delete('/account/devices/{token}', [AccountController::class, 'signOutDevice'])->whereNumber('token')->name('account.device');
});
