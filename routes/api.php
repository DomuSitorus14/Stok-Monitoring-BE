<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SensorController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\EoqRopController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\NotificationController;

// Public routes for ESP32
Route::post('/sensor/data', [SensorController::class, 'store']);
Route::get('/sensor/latest', [SensorController::class, 'latest']);
Route::get('/sensor/config', [SensorController::class, 'config']);

// Auth routes
Route::post('/login', [AuthController::class, 'login']);

// Protected routes (Dashboard/Admin)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/dashboard/charts', [DashboardController::class, 'chartData']);
    
    Route::apiResource('products', ProductController::class);
    
    Route::get('/eoq-rop', [EoqRopController::class, 'index']);
    Route::post('/eoq-rop/calculate', [EoqRopController::class, 'calculate']);
    Route::delete('/eoq-rop/{id}', [EoqRopController::class, 'destroy']);
    
    Route::get('/settings', [SettingController::class, 'index']);
    Route::post('/settings', [SettingController::class, 'store']);
    
    Route::get('/sensor/history', [SensorController::class, 'index']);
    Route::get('/notifications', [NotificationController::class, 'index']);
});
