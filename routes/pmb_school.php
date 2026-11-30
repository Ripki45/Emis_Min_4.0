<?php

use App\Http\Controllers\Pmb\SchoolAuthController;
use App\Http\Controllers\Pmb\SchoolPortalController;
use Illuminate\Support\Facades\Route;

Route::prefix('pmb/sekolah')
    ->name('pmb.school.')
    ->group(function () {
        Route::get('/login', [SchoolAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [SchoolAuthController::class, 'login'])
            ->middleware('throttle:20,1')
            ->name('login.attempt');
    });

Route::middleware(['auth', 'role:admin_sekolah'])
    ->prefix('pmb/sekolah')
    ->name('pmb.school.')
    ->group(function () {
        Route::get('/dashboard', [SchoolPortalController::class, 'dashboard'])->name('dashboard');
        Route::post('/calon-siswa', [SchoolPortalController::class, 'store'])->name('store');
        Route::get('/calon-siswa/{registration}/edit', [SchoolPortalController::class, 'edit'])->name('edit');
        Route::post('/calon-siswa/{registration}', [SchoolPortalController::class, 'update'])->name('update');
        Route::post('/calon-siswa/{registration}/reset-password', [SchoolPortalController::class, 'resetParentPassword'])->name('reset-password');
        Route::delete('/calon-siswa/{registration}', [SchoolPortalController::class, 'destroy'])->name('destroy');
        Route::post('/calon-siswa/bulk-destroy', [SchoolPortalController::class, 'bulkDestroy'])->name('bulk-destroy');
        Route::post('/logout', [SchoolAuthController::class, 'logout'])->name('logout');
    });