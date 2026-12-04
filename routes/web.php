<?php

use App\Http\Controllers\AvatarController;
use App\Http\Controllers\MinerController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Login, registration, logout and 2FA routes are registered by Laravel Fortify.

Route::redirect('/', '/miners');

Route::middleware('auth')->group(function () {
    Route::get('/miners', [MinerController::class, 'index'])->name('miners.index');
    Route::post('/miners', [MinerController::class, 'store'])->name('miners.store');

    Route::patch('/miners/{miner}/pool', [MinerController::class, 'updatePool'])
        ->middleware('throttle:pool-updates')
        ->name('miners.pool.update');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile/avatar', [AvatarController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('profile.avatar.store');

    Route::get('/users/{user}/avatar', [AvatarController::class, 'show'])->name('users.avatar');
});
