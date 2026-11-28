<?php

use App\Http\Controllers\Emis\PublicPortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPortalController::class, 'welcome'])
    ->middleware('throttle:60,1')
    ->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', fn () => to_route('emis.dashboard'))->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/emis.php';
require __DIR__.'/pmb_admin.php';