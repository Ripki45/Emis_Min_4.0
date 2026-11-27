<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', fn () => to_route('emis.dashboard'))->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/emis.php';
