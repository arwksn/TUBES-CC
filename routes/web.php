<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\VideoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [VideoController::class, 'index'])->name('videos.index');
Route::get('/videos/create', [VideoController::class, 'create'])->name('videos.create');
Route::post('/videos', [VideoController::class, 'store'])->name('videos.store');
Route::get('/videos/{video:slug}', [VideoController::class, 'show'])->name('videos.show');
Route::delete('/videos/{video:slug}', [VideoController::class, 'destroy'])->name('videos.destroy');

Route::get('/health', HealthController::class)->name('health');
