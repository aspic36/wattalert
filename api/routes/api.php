<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\MeterController;
use App\Http\Controllers\Api\MeterReadingController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\RechargeController;
use App\Http\Controllers\Api\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/settings', [SettingsController::class, 'index']);

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/me', [AuthController::class, 'updateProfile']);
    Route::get('/me/stats', [AuthController::class, 'stats']);
    Route::delete('/me', [AuthController::class, 'deleteAccount']);

    Route::get('/meters', [MeterController::class, 'index']);
    Route::post('/meters', [MeterController::class, 'store']);
    Route::get('/meters/{meter}', [MeterController::class, 'show']);
    Route::put('/meters/{meter}', [MeterController::class, 'update']);
    Route::delete('/meters/{meter}', [MeterController::class, 'destroy']);
    Route::post('/meters/{meter}/sync', [MeterController::class, 'sync']);
    Route::get('/meters/{meter}/readings', [MeterReadingController::class, 'index']);
    Route::get('/meters/{meter}/recharges', [RechargeController::class, 'index']);
    Route::post('/meters/{meter}/recharges', [RechargeController::class, 'store']);
    Route::get('/meters/{meter}/forecast', [MeterController::class, 'forecast']);
    Route::get('/meters/{meter}/notifications', [MeterController::class, 'notifications']);
    Route::get('/meters/{meter}/shares', [MeterController::class, 'shares']);
    Route::post('/meters/{meter}/shares', [MeterController::class, 'share']);
    Route::delete('/meters/{meter}/shares/{user}', [MeterController::class, 'unshare']);
    Route::get('/meters/{meter}/alert-settings', [MeterController::class, 'alertSettings']);
    Route::put('/meters/{meter}/alert-settings', [MeterController::class, 'updateAlertSettings']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{notification}', [NotificationController::class, 'markAsRead']);

    Route::get('/devices', [DeviceTokenController::class, 'index']);
    Route::post('/devices', [DeviceTokenController::class, 'store']);
    Route::delete('/devices', [DeviceTokenController::class, 'destroyAll']);
    Route::delete('/devices/{deviceToken}', [DeviceTokenController::class, 'destroy']);
});

Route::middleware(['auth:sanctum', 'admin', 'log-admin-actions'])->prefix('/admin')->group(function () {
    Route::get('/stats', [AdminController::class, 'stats']);
    Route::get('/users', [AdminController::class, 'users']);
    Route::post('/users', [AdminController::class, 'storeUser']);
    Route::patch('/users/{user}', [AdminController::class, 'updateUser']);
    Route::delete('/users/{user}', [AdminController::class, 'destroyUser']);
    Route::get('/meters', [AdminController::class, 'meters']);
    Route::post('/simulator/{meter}/{action}', [AdminController::class, 'simulator']);
    Route::get('/notifications', [AdminController::class, 'notifications']);
    Route::post('/notifications/{notification}/retry', [AdminController::class, 'retryNotification']);
    Route::get('/settings', [AdminController::class, 'settings']);
    Route::put('/settings', [AdminController::class, 'updateSettings']);
});
