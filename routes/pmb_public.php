<?php

use App\Http\Controllers\Pmb\ParentAuthController;
use App\Http\Controllers\Pmb\PublicPmbController;
use Illuminate\Support\Facades\Route;

Route::prefix('pmb')
    ->name('pmb.public.')
    ->group(function () {
        Route::get('/', [PublicPmbController::class, 'index'])->name('index');
        Route::get('/daftar', [PublicPmbController::class, 'create'])->name('register');
        Route::post('/daftar', [PublicPmbController::class, 'store'])
            ->middleware('throttle:15,1')
            ->name('register.store');
    });

Route::prefix('pmb/orang-tua')
    ->name('pmb.parent.')
    ->group(function () {
        Route::get('/login', [ParentAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [ParentAuthController::class, 'login'])
            ->middleware('throttle:20,1')
            ->name('login.attempt');
    });