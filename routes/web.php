<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PayrollApiSourceController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserImportController;
use App\Http\Controllers\Settings\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->route('dashboard')
    : redirect()->route('login'))->name('home');

Route::middleware(['auth', 'verified', 'developer'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/payroll-sources', [PayrollApiSourceController::class, 'index'])
        ->name('payroll-sources.index');
    Route::post('/payroll-sources', [PayrollApiSourceController::class, 'store'])
        ->name('payroll-sources.store');
    Route::put('/payroll-sources/{payrollApiSource}', [PayrollApiSourceController::class, 'update'])
        ->name('payroll-sources.update');
    Route::delete('/payroll-sources/{payrollApiSource}', [PayrollApiSourceController::class, 'destroy'])
        ->name('payroll-sources.destroy');
    Route::get('/users/import', [UserImportController::class, 'create'])->name('users.import.create');
    Route::post('/users/import', [UserImportController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('users.import.store');
    Route::post('/users/import/database', [UserImportController::class, 'database'])
        ->middleware('throttle:1,5')
        ->name('users.import.database');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');

    Route::redirect('/settings', '/settings/profile');
    Route::get('/settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::put('/settings/password', [ProfileController::class, 'updatePassword'])->name('password.update-current');
});
