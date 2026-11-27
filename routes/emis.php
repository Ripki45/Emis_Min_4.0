<?php

use App\Http\Controllers\Emis\GuruController;
use App\Http\Controllers\Emis\MadrasahProfileController;
use App\Http\Controllers\Emis\MutasiController;
use App\Http\Controllers\Emis\RombelController;
use App\Http\Controllers\Emis\StudentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])
    ->prefix('emis')
    ->name('emis.')
    ->group(function () {
        // Tahap 1: Profil Madrasah & Kop Surat
        Route::get('/profil', [MadrasahProfileController::class, 'edit'])->name('profil.edit');
        Route::post('/profil', [MadrasahProfileController::class, 'update'])->name('profil.update');
        Route::post('/profil/reset', [MadrasahProfileController::class, 'reset'])->name('profil.reset');

        // Tahap 2: Data Guru & GTK (EMIS 4.0)
        Route::get('/guru', [GuruController::class, 'index'])->name('guru.index');
        Route::get('/guru/create', [GuruController::class, 'create'])->name('guru.create');
        Route::post('/guru', [GuruController::class, 'store'])->name('guru.store');
        Route::get('/guru/export-json', [GuruController::class, 'exportJson'])->name('guru.export-json');
        Route::post('/guru/import', [GuruController::class, 'import'])->name('guru.import');
        Route::get('/guru/{guru}/edit', [GuruController::class, 'edit'])->name('guru.edit');
        Route::put('/guru/{guru}', [GuruController::class, 'update'])->name('guru.update');
        Route::delete('/guru/{guru}', [GuruController::class, 'destroy'])->name('guru.destroy');

        // Tahap 3: Rombel & Kenaikan Kelas MI
        Route::get('/rombel', [RombelController::class, 'index'])->name('rombel.index');
        Route::post('/rombel', [RombelController::class, 'store'])->name('rombel.store');
        Route::delete('/rombel/{rombel}', [RombelController::class, 'destroy'])->name('rombel.destroy');
        Route::post('/rombel/batch', [RombelController::class, 'batch'])->name('rombel.batch');

        // Tahap 4: Data Induk Siswa MI
        Route::get('/siswa', [StudentController::class, 'index'])->name('siswa.index');
        Route::get('/siswa/create', [StudentController::class, 'create'])->name('siswa.create');
        Route::post('/siswa', [StudentController::class, 'store'])->name('siswa.store');
        Route::get('/siswa/{student}/edit', [StudentController::class, 'edit'])->name('siswa.edit');
        Route::put('/siswa/{student}', [StudentController::class, 'update'])->name('siswa.update');
        Route::delete('/siswa/{student}', [StudentController::class, 'destroy'])->name('siswa.destroy');

        // Tahap 5: Mutasi Masuk & Keluar
        Route::get('/mutasi', [MutasiController::class, 'index'])->name('mutasi.index');
        Route::post('/mutasi/keluar', [MutasiController::class, 'storeKeluar'])->name('mutasi.keluar');
    });