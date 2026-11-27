<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])
    ->prefix('emis')
    ->name('emis.')
    ->group(function () {
        // Akan kita isi satu per satu di Tahap 1 s.d. Tahap 9
    });