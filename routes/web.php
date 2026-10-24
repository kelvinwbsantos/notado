<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\CelebrationController;
use App\Http\Controllers\JiraWebhookController;
use App\Http\Controllers\LeadershipController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\RecognitionController;
use App\Http\Controllers\RecognitionFeedController;
use App\Http\Controllers\TriggerController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/equipe')->name('home');

Route::post('webhooks/jira/{secret}', JiraWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('webhooks.jira');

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

Route::middleware(['auth', 'verified', 'can:administer'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('jira', [Admin\JiraConnectionController::class, 'show'])->name('jira-connection.show');
    Route::get('jira/conectar', [Admin\JiraConnectionController::class, 'connect'])->name('jira-connection.connect');
    Route::get('jira/callback', [Admin\JiraConnectionController::class, 'callback'])->name('jira-connection.callback');
    Route::post('jira/site', [Admin\JiraConnectionController::class, 'selectSite'])->name('jira-connection.site');
    Route::delete('jira', [Admin\JiraConnectionController::class, 'disconnect'])->name('jira-connection.disconnect');
    Route::get('equipes', [Admin\TeamController::class, 'index'])->name('teams.index');
    Route::post('equipes', [Admin\TeamController::class, 'store'])->name('teams.store');
    Route::patch('equipes/{team}', [Admin\TeamController::class, 'update'])->name('teams.update');
    Route::get('equipes/{team}/jira', [Admin\JiraController::class, 'show'])->name('jira.show');
    Route::put('equipes/{team}/jira/status', [Admin\JiraController::class, 'updateStatuses'])->name('jira.statuses');
    Route::post('equipes/{team}/jira/vincular', [Admin\JiraController::class, 'linkPeople'])->name('jira.link');
    Route::patch('equipes/{team}/jira/pessoas/{person}', [Admin\JiraController::class, 'linkPerson'])->name('jira.person');
    Route::post('equipes/{team}/jira/sincronizar', [Admin\JiraController::class, 'sync'])->name('jira.sync');
    Route::get('pessoas', [Admin\PersonController::class, 'index'])->name('people.index');
    Route::patch('pessoas/{person}', [Admin\PersonController::class, 'update'])->name('people.update');
});

require __DIR__.'/settings.php';
