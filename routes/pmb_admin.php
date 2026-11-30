<?php

use App\Http\Controllers\Pmb\AccountManagementController;
use App\Http\Controllers\Pmb\ClassSortingController;
use App\Http\Controllers\Pmb\FrontendSettingController;
use App\Http\Controllers\Pmb\MasterSchoolController;
use App\Http\Controllers\Pmb\RegistrationAdminController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:superadmin'])
    ->prefix('pmb/admin')
    ->name('pmb.admin.')
    ->group(function () {
        // Tahap PMB-1: Master Sekolah Asal & Jenis Pendaftar
        Route::get('/master-sekolah', [MasterSchoolController::class, 'index'])->name('master-sekolah.index');
        Route::post('/master-sekolah', [MasterSchoolController::class, 'storeSchool'])->name('master-sekolah.store');
        Route::post('/master-sekolah/bulk-destroy', [MasterSchoolController::class, 'bulkDestroySchools'])->name('master-sekolah.bulk-destroy');
        Route::put('/master-sekolah/{masterSchool}', [MasterSchoolController::class, 'updateSchool'])->name('master-sekolah.update');
        Route::delete('/master-sekolah/{masterSchool}', [MasterSchoolController::class, 'destroySchool'])->name('master-sekolah.destroy');

        Route::post('/jenis-pendaftar', [MasterSchoolController::class, 'storeType'])->name('jenis-pendaftar.store');
        Route::put('/jenis-pendaftar/{type}', [MasterSchoolController::class, 'updateType'])->name('jenis-pendaftar.update');
        Route::delete('/jenis-pendaftar/{type}', [MasterSchoolController::class, 'destroyType'])->name('jenis-pendaftar.destroy');

        // Tahap PMB-1: Manajemen Akun (3 Role)
        Route::get('/akun', [AccountManagementController::class, 'index'])->name('akun.index');
        Route::post('/akun', [AccountManagementController::class, 'store'])->name('akun.store');
        Route::post('/akun/bulk-action', [AccountManagementController::class, 'bulkAction'])->name('akun.bulk-action');
        Route::put('/akun/{user}', [AccountManagementController::class, 'update'])->name('akun.update');
        Route::delete('/akun/{user}', [AccountManagementController::class, 'destroy'])->name('akun.destroy');

        // Tahap PMB-2: CMS Tampilan Depan & Banner Slide
        Route::get('/tampilan-depan', [FrontendSettingController::class, 'index'])->name('tampilan-depan.index');
        Route::post('/tampilan-depan/settings', [FrontendSettingController::class, 'updateSettings'])->name('tampilan-depan.settings');
        Route::post('/tampilan-depan/banners', [FrontendSettingController::class, 'storeBanner'])->name('tampilan-depan.banners.store');
        Route::post('/tampilan-depan/banners/{banner}', [FrontendSettingController::class, 'updateBanner'])->name('tampilan-depan.banners.update');
        Route::delete('/tampilan-depan/banners/{banner}', [FrontendSettingController::class, 'destroyBanner'])->name('tampilan-depan.banners.destroy');

        // Tahap PMB-4: Data Calon Siswa, Export Excel & Verifikasi Daftar Ulang
        Route::get('/calon-siswa', [RegistrationAdminController::class, 'index'])->name('calon-siswa.index');
        Route::get('/calon-siswa/export-json', [RegistrationAdminController::class, 'exportJson'])->name('calon-siswa.export-json');
        Route::post('/calon-siswa', [RegistrationAdminController::class, 'store'])->name('calon-siswa.store');
        Route::post('/calon-siswa/bulk-action', [RegistrationAdminController::class, 'bulkAction'])->name('calon-siswa.bulk-action');
        Route::get('/calon-siswa/{registration}/edit', [RegistrationAdminController::class, 'edit'])->name('calon-siswa.edit');
        Route::post('/calon-siswa/{registration}', [RegistrationAdminController::class, 'update'])->name('calon-siswa.update');
        Route::post('/calon-siswa/{registration}/verifikasi', [RegistrationAdminController::class, 'verifyDaftarUlang'])->name('calon-siswa.verifikasi');
        Route::delete('/calon-siswa/{registration}', [RegistrationAdminController::class, 'destroy'])->name('calon-siswa.destroy');

        // Tahap PMB-4: Sorting Perkelas & Sinkronisasi 1-Klik ke EMIS
        Route::get('/sorting-kelas', [ClassSortingController::class, 'index'])->name('sorting-kelas.index');
        Route::post('/sorting-kelas/assign', [ClassSortingController::class, 'assignRombel'])->name('sorting-kelas.assign');
        Route::post('/sorting-kelas/auto-plot', [ClassSortingController::class, 'autoPlot'])->name('sorting-kelas.auto-plot');
        Route::post('/sorting-kelas/sync-emis', [ClassSortingController::class, 'syncToEmis'])->name('sorting-kelas.sync-emis');
    });