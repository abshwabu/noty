<?php

use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'landing']);
Route::get('/download', [PublicController::class, 'downloads'])->middleware('throttle:60,1');
Route::get('/download/{platform}/{version?}', [PublicController::class, 'download'])->where('platform', '[A-Za-z0-9_-]+')->where('version', '[A-Za-z0-9._-]+')->middleware('throttle:30,1');
Route::get('/privacy', fn () => app(PublicController::class)->legal('privacy'));
Route::get('/terms', fn () => app(PublicController::class)->legal('terms'));
Route::get('/changelog', [PublicController::class, 'changelog']);
Route::get('/sitemap.xml', [PublicController::class, 'sitemap']);
Route::get('/robots.txt', [PublicController::class, 'robots']);
