<?php

use App\Http\Controllers\Supervisor\AlertController;
use App\Http\Controllers\Supervisor\DashboardController;
use App\Http\Controllers\Supervisor\MessageController;
use App\Http\Controllers\Supervisor\ReportController;
use App\Http\Controllers\Supervisor\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:superviseur'])->prefix('superviseur')->name('supervisor.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/api/summary', [DashboardController::class, 'summary'])->name('api.summary');
    Route::get('/api/series', [DashboardController::class, 'series'])->name('api.series');
    Route::get('/api/latest', [DashboardController::class, 'latest'])->name('api.latest');
    Route::get('/api/map', [DashboardController::class, 'map'])->name('api.map');
    Route::get('/live-data', [DashboardController::class, 'liveData'])->name('api.live');

    Route::get('/rapport-hebdomadaire.csv', [ReportController::class, 'csv'])->name('report.csv');
    Route::get('/rapport-hebdomadaire', [ReportController::class, 'print'])->name('report.print');

    Route::get('/alertes', [AlertController::class, 'index'])->name('alerts.index');
    Route::get('/alertes/live-data', [AlertController::class, 'liveData'])->name('alerts.live');
    Route::get('/alertes/{alert}', [AlertController::class, 'show'])->name('alerts.show');
    Route::post('/alertes/{alert}/decision', [AlertController::class, 'decide'])->name('alerts.decide');

    Route::get('/parametres', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::post('/api/params/preview', [SettingsController::class, 'preview'])->name('api.params.preview');
    Route::put('/parametres', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::post('/messages', [MessageController::class, 'store'])->name('messages.store');
    Route::patch('/messages/{message}/archiver', [MessageController::class, 'archive'])->name('messages.archive');
});