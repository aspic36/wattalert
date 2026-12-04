<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('admin.dashboard'));

Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])
    ->middleware('throttle:6,1')
    ->name('admin.login.store');

Route::middleware(['auth', 'admin', 'log-admin-actions'])->prefix('/admin')->name('admin.')->group(function () {
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [AdminWebController::class, 'dashboard'])->name('dashboard');

    Route::get('/users', [AdminWebController::class, 'users'])->name('users');
    Route::post('/users', [AdminWebController::class, 'storeUser'])->name('users.store');
    Route::post('/users/{user}/status', [AdminWebController::class, 'toggleUserStatus'])->name('users.status');
    Route::post('/users/{user}/password', [AdminWebController::class, 'resetUserPassword'])->name('users.password');

    Route::get('/meters', [AdminWebController::class, 'meters'])->name('meters');
    Route::get('/meters/{meter}', [AdminWebController::class, 'meterDetails'])->name('meters.show');

    Route::get('/simulateur/{meter}', [AdminWebController::class, 'simulator'])->name('simulator');
    Route::post('/simulateur/{meter}', [AdminWebController::class, 'simulatorAction'])->name('simulator.action');

    Route::get('/notifications', [AdminWebController::class, 'notifications'])->name('notifications');
    Route::post('/notifications/{notification}/retry', [AdminWebController::class, 'retryNotification'])->name('notifications.retry');

    Route::get('/parametres', [AdminWebController::class, 'settings'])->name('settings');
    Route::post('/parametres', [AdminWebController::class, 'updateSettings'])->name('settings.update');
});
