<?php

use App\Interfaces\Http\Controllers\AuthController;
use App\Interfaces\Http\Controllers\EventController;
use App\Interfaces\Http\Controllers\HealthController;
use App\Interfaces\Http\Controllers\MetricsController;
use App\Interfaces\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);
Route::get('/metrics', MetricsController::class);

// Auth
Route::middleware('throttle:auth')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
});
Route::middleware('auth:sanctum')->post('/auth/logout', [AuthController::class, 'logout']);

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    // Events
    Route::get('/events', [EventController::class, 'index']);
    Route::get('/events/{id}', [EventController::class, 'show']);
    Route::post('/events', [EventController::class, 'store']);
    Route::delete('/events/{id}', [EventController::class, 'destroy']);

    // Tickets
    Route::middleware('throttle:purchase')->post('/events/{eventId}/tickets/purchase', [TicketController::class, 'purchase']);
    Route::get('/tickets', [TicketController::class, 'index']);
    Route::get('/tickets/{id}', [TicketController::class, 'show']);
    Route::post('/tickets/{id}/cancel', [TicketController::class, 'cancel']);
});
