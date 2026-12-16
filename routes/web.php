<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\ActivityUpdateController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:20,1');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::patch('activities/{activity}/archive', [ActivityController::class, 'toggleArchive'])->name('activities.archive');
    Route::resource('activities', ActivityController::class)->except('destroy');
    Route::post('activities/{activity}/updates', [ActivityUpdateController::class, 'store'])
        ->middleware('throttle:60,1')->name('activities.updates.store');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'password'])->name('profile.password');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::patch('users/{user}/active', [UserController::class, 'toggleActive'])->name('users.active');
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
    });
});
