<?php

use App\Http\Controllers\Pmb\PublicPmbController;
use App\Http\Controllers\Pmb\WilayahController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPmbController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('home');

Route::get('/api/wilayah/{endpoint}', [WilayahController::class, 'show'])
    ->where('endpoint', '(provinces|(regencies|districts|villages)/\d+)\.json')
    ->middleware('throttle:120,1')
    ->name('api.wilayah');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', fn () => to_route('emis.dashboard'))->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/emis.php';
require __DIR__.'/pmb_admin.php';
require __DIR__.'/pmb_public.php';
require __DIR__.'/pmb_parent.php';
require __DIR__.'/pmb_school.php';
