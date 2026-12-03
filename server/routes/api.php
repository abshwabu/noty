<?php
use App\Http\Controllers\SyncController;
use App\Http\Controllers\AppUpdateController;
use Illuminate\Support\Facades\Route;
Route::middleware('sync.maintenance')->group(function () {
Route::get('/health', [SyncController::class, 'health']);
Route::get('/config', [SyncController::class, 'config']);
Route::get('/app/latest', [AppUpdateController::class, 'latest'])->middleware('throttle:30,1');
Route::post('/register', [SyncController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [SyncController::class, 'login'])->middleware('throttle:20,1');
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [SyncController::class, 'logout']); Route::get('/me', [SyncController::class, 'me']);
    Route::delete('/me', [SyncController::class, 'deleteAccount']); Route::get('/me/export', [SyncController::class, 'export']);
    Route::get('/devices', [SyncController::class, 'devices']); Route::post('/devices', [SyncController::class, 'createDevice']); Route::delete('/devices/{device}', [SyncController::class, 'revokeDevice']);
    Route::get('/vaults', [SyncController::class, 'vaults']); Route::post('/vaults', [SyncController::class, 'createVault']); Route::delete('/vaults/{vault}', [SyncController::class, 'deleteVault']);
    Route::get('/vaults/{vault}/manifest', [SyncController::class, 'manifest']); Route::post('/vaults/{vault}/push', [SyncController::class, 'push']); Route::post('/vaults/{vault}/ack', [SyncController::class, 'ack']);
    Route::post('/uploads', [SyncController::class, 'createUpload']); Route::put('/uploads/{upload}/chunk/{n}', [SyncController::class, 'uploadChunk']); Route::post('/uploads/{upload}/chunk/{n}', [SyncController::class, 'uploadChunk']); Route::post('/uploads/{upload}/finish', [SyncController::class, 'finishUpload']);
    Route::get('/blobs/{hash}', [SyncController::class, 'blob']); Route::get('/vaults/{vault}/blob-requests', [SyncController::class, 'blobRequests']); Route::post('/vaults/{vault}/blob-requests', [SyncController::class, 'createBlobRequest']);
    Route::get('/sync-history', [SyncController::class, 'history']); Route::post('/sync-sessions', [SyncController::class, 'startSession']); Route::patch('/sync-sessions/{session}', [SyncController::class, 'finishSession']);
});
});
