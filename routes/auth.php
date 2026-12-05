<?php

use App\Http\Controllers\Asc\AscReportController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'showLoginForm'])
    ->middleware('guest')
    ->name('login');

Route::post('/login', [LoginController::class, 'login'])
    ->middleware(['guest', 'throttle:5,1'])
    ->name('login.submit');

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:asc'])->prefix('asc')->name('asc.')->group(function () {
    Route::get('/signaler', [AscReportController::class, 'create'])->name('report.create');
    Route::post('/signaler', [AscReportController::class, 'store'])->name('report.store');
    Route::get('/signalements', [AscReportController::class, 'index'])->name('reports.index');
});