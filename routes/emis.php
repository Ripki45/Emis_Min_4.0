<?php

use App\Http\Controllers\Emis\CetakMassalController;
use App\Http\Controllers\Emis\DashboardController;
use App\Http\Controllers\Emis\EksporController;
use App\Http\Controllers\Emis\GuruController;
use App\Http\Controllers\Emis\MadrasahProfileController;
use App\Http\Controllers\Emis\MutasiController;
use App\Http\Controllers\Emis\RdmController;
use App\Http\Controllers\Emis\RekapController;
use App\Http\Controllers\Emis\RombelController;
use App\Http\Controllers\Emis\StudentController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Emis\PublicPortalController;

// Tahap 9: Portal Publik Cek Data Siswa via NISN (tanpa login)
Route::get('/cek-nisn', [PublicPortalController::class, 'index'])
    ->middleware('throttle:30,1')
    ->name('emis.public.cek-nisn');
Route::middleware(['auth', 'verified', 'role:superadmin'])
    ->prefix('emis')
    ->name('emis.')
    ->group(function () {
        // Tahap 7: Dashboard Statistik & Rekapitulasi Usia MI
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/rekap', [RekapController::class, 'index'])->name('rekap.index');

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

        // Tahap 6: Nilai RDM MI (Smt 1-12)
        Route::get('/rdm', [RdmController::class, 'index'])->name('rdm.index');
        Route::put('/rdm/{student}', [RdmController::class, 'update'])->name('rdm.update');
        Route::post('/rdm/import', [RdmController::class, 'import'])->name('rdm.import');

        // Tahap 8: Menu Cetak Massal & Ekspor/Impor/Backup
        Route::get('/cetak-massal', [CetakMassalController::class, 'index'])->name('cetak-massal.index');

        Route::get('/ekspor', [EksporController::class, 'index'])->name('ekspor.index');
        Route::get('/ekspor/students-json', [EksporController::class, 'exportStudentsJson'])->name('ekspor.students-json');
        Route::post('/ekspor/import-students', [EksporController::class, 'importStudents'])->name('ekspor.import-students');
        Route::get('/ekspor/backup-json', [EksporController::class, 'backupJson'])->name('ekspor.backup-json');
        Route::post('/ekspor/restore-json', [EksporController::class, 'restoreJson'])->name('ekspor.restore-json');
        Route::post('/ekspor/clear-data', [EksporController::class, 'clearData'])->name('ekspor.clear-data');
    });
    