<?php

use App\Http\Controllers\Admin\AppController;
use App\Http\Controllers\Admin\CollectionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FileController;
use App\Http\Controllers\Admin\GrantController;
use App\Http\Controllers\Admin\RecordController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\SetupAdminController;
use App\Http\Controllers\Connect\AuthorizationController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/home');

Route::get('/connect/authorize', [AuthorizationController::class, 'start'])
    ->middleware('throttle:connect')
    ->name('connect.start');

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
    Route::get('/connect/{requestId}', [AuthorizationController::class, 'show'])
        ->name('connect.show');
    Route::post('/connect/{requestId}/approve', [AuthorizationController::class, 'approve'])
        ->middleware('throttle:connect')
        ->name('connect.approve');
    Route::get('/home', DashboardController::class)->name('home');
    Route::post('/admin/apps', [AppController::class, 'store'])->name('admin.apps.store');
    Route::get('/admin/apps/{appId}', [AppController::class, 'show'])->name('admin.apps.show');
    Route::delete('/admin/apps/{appId}', [AppController::class, 'destroy'])->name('admin.apps.destroy');
    Route::patch('/admin/apps/{appId}/grants/{grantId}', [GrantController::class, 'update'])
        ->name('admin.grants.update');
    Route::delete('/admin/apps/{appId}/grants/{grantId}', [GrantController::class, 'destroy'])
        ->name('admin.grants.destroy');
    Route::post('/admin/apps/{appId}/files', [FileController::class, 'upload'])->name('admin.files.store');
    Route::delete('/admin/files/{fileId}', [FileController::class, 'delete'])->name('admin.files.destroy');
    Route::post('/admin/apps/{appId}/collections', [CollectionController::class, 'store'])
        ->name('admin.collections.store');
    Route::get('/admin/apps/{appId}/collections/{collectionId}', [CollectionController::class, 'show'])
        ->name('admin.collections.show');
    Route::delete('/admin/apps/{appId}/collections/{collectionId}', [CollectionController::class, 'destroy'])
        ->name('admin.collections.destroy');
    Route::post('/admin/apps/{appId}/collections/{collectionId}/records', [RecordController::class, 'store'])
        ->name('admin.records.store');
    Route::patch('/admin/records/{recordId}', [RecordController::class, 'update'])
        ->name('admin.records.update');
    Route::delete('/admin/records/{recordId}', [RecordController::class, 'destroy'])
        ->name('admin.records.destroy');
    Route::post('/auth/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
