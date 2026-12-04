<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\EventController;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('profile', [AuthController::class, 'profile']);

    Route::middleware('abilities:events:read')->group(function (): void {
        Route::get('/events', [EventController::class, 'index']);
        Route::get('/events/{kode_event}', [EventController::class, 'show']);
    });

    Route::middleware('abilities:events:create')->group(function (): void {
        Route::post('/events', [EventController::class, 'store']);
    });

    Route::middleware('abilities:events:update')->group(function (): void {
        Route::put('/events/{kode_event}', [EventController::class, 'update']);
        Route::patch('/events/{kode_event}', [EventController::class, 'update']);
    });

    Route::middleware('abilities:events:delete')->group(function (): void {
        Route::delete('/events/{kode_event}', [EventController::class, 'destroy']);
    });
});
