<?php

use App\Http\Controllers\Asc\AscReportController;
use App\Http\Controllers\LoginController;
use Illuminate\Support\Facades\Route;

// Espace professionnel isolé de l'espace public citoyen.
Route::get('/pro/login', [LoginController::class, 'showLoginForm'])
    ->middleware('guest')
    ->name('login');

Route::post('/pro/login', [LoginController::class, 'login'])
    ->middleware(['guest', 'throttle:5,1'])
    ->name('login.submit');

// Deuxième étape : validation du code OTP à 6 chiffres (espace professionnel).
Route::get('/pro/verify-otp', [LoginController::class, 'showVerifyOtp'])
    ->middleware('guest')
    ->name('login.verify');

Route::post('/pro/verify-otp', [LoginController::class, 'verifyOtp'])
    ->middleware('guest')
    ->name('login.verify.submit');

Route::post('/pro/verify-otp/resend', [LoginController::class, 'resendOtp'])
    ->middleware(['guest', 'throttle:5,1'])
    ->name('login.verify.resend');

// Ancienne URL conservée comme redirection pour les liens déjà partagés.
Route::redirect('/login', '/pro/login')->name('login.legacy');

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:asc'])->prefix('asc')->name('asc.')->group(function () {
    Route::get('/signaler', [AscReportController::class, 'create'])->name('report.create');
    Route::post('/signaler', [AscReportController::class, 'store'])->name('report.store');
    Route::get('/signalements', [AscReportController::class, 'index'])->name('reports.index');
});