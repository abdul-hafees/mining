<?php

use App\Http\Controllers\MinerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\TwoFactorToggleController;
use Illuminate\Support\Facades\Route;

Route::pattern('miner', '[0-9]+');

Route::redirect('/', '/miners');

Route::middleware('auth')->group(function () {
    Route::get('/miners', [MinerController::class, 'index'])->name('miners.index');
    Route::get('/miners/create', [MinerController::class, 'create'])->name('miners.create');
    Route::post('/miners', [MinerController::class, 'store'])
        ->middleware('throttle:miner-create')
        ->name('miners.store');
    Route::get('/miners/{miner}', [MinerController::class, 'edit'])->name('miners.edit');
    Route::patch('/miners/{miner}/pool', [MinerController::class, 'updatePool'])
        ->middleware('throttle:miner-pool-update')
        ->name('miners.pool.update');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/photo', [ProfilePhotoController::class, 'show'])->name('profile.photo.show');
    Route::post('/profile/photo', [ProfilePhotoController::class, 'update'])
        ->middleware('throttle:profile-photo')
        ->name('profile.photo.update');
    Route::delete('/profile/photo', [ProfilePhotoController::class, 'destroy'])->name('profile.photo.destroy');

    Route::middleware('throttle:two-factor-toggle')->group(function () {
        Route::post('/profile/two-factor', [TwoFactorToggleController::class, 'store'])->name('profile.two-factor.enable');
        Route::delete('/profile/two-factor', [TwoFactorToggleController::class, 'destroy'])->name('profile.two-factor.disable');
    });
});
