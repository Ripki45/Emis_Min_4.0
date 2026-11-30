<?php

use App\Http\Controllers\Pmb\ParentAuthController;
use App\Http\Controllers\Pmb\ParentPortalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:orang_tua'])
    ->prefix('pmb/orang-tua')
    ->name('pmb.parent.')
    ->group(function () {
        Route::get('/dashboard', [ParentPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/formulir', [ParentPortalController::class, 'form'])->name('form');
        Route::post('/profil', [ParentPortalController::class, 'updateProfile'])->name('profil.update');
        Route::post('/password', [ParentPortalController::class, 'updatePassword'])->name('password.update');
        Route::post('/logout', [ParentAuthController::class, 'logout'])->name('logout');
    });