<?php

use App\Http\Controllers\Api\V1\AppController;
use App\Http\Controllers\Api\V1\CollectionController;
use App\Http\Controllers\Api\V1\ConnectTokenController;
use App\Http\Controllers\Api\V1\FileController;
use App\Http\Controllers\Api\V1\RecordController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/health', fn (): JsonResponse => response()->json(['status' => 'ok']))
        ->name('health');
    Route::post('/connect/token', ConnectTokenController::class)
        ->middleware('throttle:connect')
        ->name('connect.token');

    Route::middleware(['web', 'datahort.auth'])->group(function (): void {
        Route::get('/apps', [AppController::class, 'index'])->name('apps.index');
        Route::post('/apps', [AppController::class, 'store'])->name('apps.store');
        Route::get('/apps/{appId}', [AppController::class, 'show'])->name('apps.show');
        Route::patch('/apps/{appId}', [AppController::class, 'update'])->name('apps.update');
        Route::delete('/apps/{appId}', [AppController::class, 'destroy'])->name('apps.destroy');

        Route::get('/apps/{appId}/collections', [CollectionController::class, 'index'])
            ->name('collections.index');
        Route::post('/apps/{appId}/collections', [CollectionController::class, 'store'])
            ->name('collections.store');
        Route::get('/apps/{appId}/collections/{collectionSlug}', [CollectionController::class, 'show'])
            ->name('collections.show');
        Route::patch('/apps/{appId}/collections/{collectionSlug}', [CollectionController::class, 'update'])
            ->name('collections.update');
        Route::delete('/apps/{appId}/collections/{collectionSlug}', [CollectionController::class, 'destroy'])
            ->name('collections.destroy');

        Route::get('/apps/{appId}/collections/{collectionSlug}/records', [RecordController::class, 'index'])
            ->name('records.index');
        Route::post('/apps/{appId}/collections/{collectionSlug}/records', [RecordController::class, 'store'])
            ->name('records.store');
        Route::get('/records/{recordId}', [RecordController::class, 'show'])->name('records.show');
        Route::patch('/records/{recordId}', [RecordController::class, 'update'])->name('records.update');
        Route::delete('/records/{recordId}', [RecordController::class, 'destroy'])->name('records.destroy');

        Route::post('/apps/{appId}/files', [FileController::class, 'store'])->name('files.store');
        Route::get('/files/{fileId}', [FileController::class, 'show'])->name('files.show');
        Route::get('/files/{fileId}/content', [FileController::class, 'content'])->name('files.content');
        Route::delete('/files/{fileId}', [FileController::class, 'destroy'])->name('files.destroy');
    });
});
