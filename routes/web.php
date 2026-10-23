<?php

use App\Http\Controllers\CelebrationController;
use App\Http\Controllers\RecognitionFeedController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/equipe')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('equipe', [RecognitionFeedController::class, 'team'])->name('recognitions.team');
    Route::get('empresa', [RecognitionFeedController::class, 'company'])->name('recognitions.company');
    Route::post('reconhecimentos/{recognition}/celebrar', [CelebrationController::class, 'store'])->name('recognitions.celebrations.store');
    Route::delete('reconhecimentos/{recognition}/celebrar', [CelebrationController::class, 'destroy'])->name('recognitions.celebrations.destroy');
    Route::inertia('reconhecer', 'recognitions/create')->name('recognitions.create');
    Route::inertia('gatilhos', 'triggers/index')->name('triggers.index');
    Route::inertia('lideranca', 'leadership/index')->name('leadership.index');
});

require __DIR__.'/settings.php';
