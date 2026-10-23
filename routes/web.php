<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/equipe')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('equipe', 'recognitions/team')->name('recognitions.team');
    Route::inertia('empresa', 'recognitions/company')->name('recognitions.company');
    Route::inertia('reconhecer', 'recognitions/create')->name('recognitions.create');
    Route::inertia('gatilhos', 'triggers/index')->name('triggers.index');
    Route::inertia('lideranca', 'leadership/index')->name('leadership.index');
});

require __DIR__.'/settings.php';
