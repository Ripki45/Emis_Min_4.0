<?php

use App\Http\Controllers\Pmb\AccountManagementController;
use App\Http\Controllers\Pmb\MasterSchoolController;
use App\Http\Controllers\Pmb\FrontendSettingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:superadmin'])
    ->prefix('pmb/admin')
    ->name('pmb.admin.')
    ->group(function () {
        // Tahap PMB-1: Master Sekolah Asal & Jenis Pendaftar
        Route::get('/master-sekolah', [MasterSchoolController::class, 'index'])->name('master-sekolah.index');
        Route::post('/master-sekolah', [MasterSchoolController::class, 'storeSchool'])->name('master-sekolah.store');
        Route::put('/master-sekolah/{masterSchool}', [MasterSchoolController::class, 'updateSchool'])->name('master-sekolah.update');
        Route::delete('/master-sekolah/{masterSchool}', [MasterSchoolController::class, 'destroySchool'])->name('master-sekolah.destroy');
        Route::post('/master-sekolah/bulk-destroy', [MasterSchoolController::class, 'bulkDestroySchools'])->name('master-sekolah.bulk-destroy');

        Route::post('/jenis-pendaftar', [MasterSchoolController::class, 'storeType'])->name('jenis-pendaftar.store');
        Route::put('/jenis-pendaftar/{type}', [MasterSchoolController::class, 'updateType'])->name('jenis-pendaftar.update');
        Route::delete('/jenis-pendaftar/{type}', [MasterSchoolController::class, 'destroyType'])->name('jenis-pendaftar.destroy');

        // Tahap PMB-1: Manajemen Akun (Superadmin, Admin Sekolah, Orang Tua)
        Route::get('/akun', [AccountManagementController::class, 'index'])->name('akun.index');
        Route::post('/akun', [AccountManagementController::class, 'store'])->name('akun.store');
        Route::put('/akun/{user}', [AccountManagementController::class, 'update'])->name('akun.update');
        Route::delete('/akun/{user}', [AccountManagementController::class, 'destroy'])->name('akun.destroy');
        Route::post('/akun/bulk-action', [AccountManagementController::class, 'bulkAction'])->name('akun.bulk-action');

        // Tahap PMB-2: CMS Tampilan Depan & Banner Slide
        Route::get('/tampilan-depan', [FrontendSettingController::class, 'index'])->name('tampilan-depan.index');
        Route::post('/tampilan-depan/settings', [FrontendSettingController::class, 'updateSettings'])->name('tampilan-depan.settings');
        Route::post('/tampilan-depan/banners', [FrontendSettingController::class, 'storeBanner'])->name('tampilan-depan.banners.store');
        Route::post('/tampilan-depan/banners/{banner}', [FrontendSettingController::class, 'updateBanner'])->name('tampilan-depan.banners.update');
        Route::delete('/tampilan-depan/banners/{banner}', [FrontendSettingController::class, 'destroyBanner'])->name('tampilan-depan.banners.destroy');
    });