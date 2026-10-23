<?php

use App\Http\Controllers\CelebrationController;
use App\Http\Controllers\LeadershipController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\RecognitionController;
use App\Http\Controllers\RecognitionFeedController;
use App\Http\Controllers\TriggerController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/equipe')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('equipe', [RecognitionFeedController::class, 'team'])->name('recognitions.team');
    Route::get('empresa', [RecognitionFeedController::class, 'company'])->name('recognitions.company');
    Route::post('reconhecimentos/{recognition}/celebrar', [CelebrationController::class, 'store'])->name('recognitions.celebrations.store');
    Route::delete('reconhecimentos/{recognition}/celebrar', [CelebrationController::class, 'destroy'])->name('recognitions.celebrations.destroy');
    Route::get('reconhecer', [RecognitionController::class, 'create'])->name('recognitions.create');
    Route::post('reconhecer', [RecognitionController::class, 'store'])->name('recognitions.store');
    Route::get('pessoas/busca', [PersonController::class, 'search'])->name('people.search');
    Route::get('pessoas/{person}', [PersonController::class, 'show'])->name('people.show');
    Route::get('gatilhos', [TriggerController::class, 'index'])->name('triggers.index');
    Route::post('gatilhos/pessoas/{person}/adiar', [TriggerController::class, 'defer'])->name('triggers.defer');
    Route::get('lideranca', [LeadershipController::class, 'index'])->name('leadership.index');
});

require __DIR__.'/settings.php';
