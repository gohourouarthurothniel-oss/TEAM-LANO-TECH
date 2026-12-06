<?php
use App\Http\Controllers\Admin\LocalityController;
use App\Http\Controllers\Admin\SyndromeController;
use App\Http\Controllers\Supervisor\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::patch('/users/{user}/toggle', [UserController::class, 'toggleActive'])->name('users.toggle');

    Route::get('/localities', [LocalityController::class, 'index'])->name('localities.index');
    Route::post('/localities', [LocalityController::class, 'store'])->name('localities.store');
    Route::put('/localities/{locality}', [LocalityController::class, 'update'])->name('localities.update');
    Route::patch('/localities/{locality}/toggle', [LocalityController::class, 'toggleActive'])->name('localities.toggle');

    Route::get('/syndromes', [SyndromeController::class, 'index'])->name('syndromes.index');
    Route::post('/syndromes', [SyndromeController::class, 'store'])->name('syndromes.store');
    Route::patch('/syndromes/{syndrome}/toggle', [SyndromeController::class, 'toggleActive'])->name('syndromes.toggle');
});