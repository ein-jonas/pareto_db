<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\SetupAdminController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/home');

Route::middleware('guest')->group(function (): void {
    Route::get('/setup', [SetupAdminController::class, 'show'])->name('setup');
    Route::post('/setup', [SetupAdminController::class, 'store'])
        ->middleware('throttle:setup')
        ->name('setup.store');

    Route::get('/auth/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/auth/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::view('/home', 'home')->name('home');
    Route::post('/auth/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
