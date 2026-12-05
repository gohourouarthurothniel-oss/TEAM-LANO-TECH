<?php

use App\Http\Controllers\Citizen\FeedController;
use App\Http\Controllers\Citizen\HomeController;
use App\Http\Controllers\Citizen\OrientationController;
use App\Http\Controllers\Citizen\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'landing'])->name('landing');
Route::get('/accueil', [HomeController::class, 'index'])->name('citizen.home');

Route::get('/signaler', [ReportController::class, 'create'])->name('citizen.report.create');
Route::post('/signaler', [ReportController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('citizen.report.store');

Route::get('/orientation/{token}', [OrientationController::class, 'show'])->name('citizen.orientation.show');
Route::post('/orientation/{token}', [OrientationController::class, 'store'])->name('citizen.orientation.store');
Route::get('/resultat/{token}', [OrientationController::class, 'result'])->name('citizen.result');

Route::get('/prevention', [FeedController::class, 'index'])->name('citizen.feed');
Route::get('/regles', [OrientationController::class, 'rules'])->name('citizen.rules');

Route::get('/api/localities', [HomeController::class, 'localitiesApi']);
Route::get('/api/syndromes', [HomeController::class, 'syndromesApi']);
Route::get('/api/feed/{locality}', [FeedController::class, 'api']);