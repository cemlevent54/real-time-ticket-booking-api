<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use Illuminate\Support\Facades\Route;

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

// Authentication Routes
Route::prefix('auth')->group(function () {
    // Public routes (no authentication required)
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    // Protected routes (authentication required)
    // JWT middleware kullanılıyor (stateless authentication)
    Route::middleware('jwt.auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// Event Routes (Protected - JWT authentication required)
Route::prefix('events')->middleware('jwt.auth')->group(function () {
    Route::get('/', [EventController::class, 'index']);                    // GET /api/events - List all events
    Route::post('/', [EventController::class, 'store']);                   // POST /api/events - Create event (otomatik seat oluşturur)

    // Spesifik route'lar önce (daha spesifik olanlar önce gelmeli)
    Route::get('/{id}/seats', [\App\Http\Controllers\SeatController::class, 'index']); // GET /api/events/{id}/seats - List seats for event
    Route::post('/{id}/seats', [EventController::class, 'createSeats']);  // POST /api/events/{id}/seats - Create seats for existing event

    // Genel route'lar sonra
    Route::get('/{id}', [EventController::class, 'show']);                // GET /api/events/{id} - Get single event
    Route::put('/{id}', [EventController::class, 'update']);                // PUT /api/events/{id} - Update event
    Route::delete('/{id}', [EventController::class, 'destroy']);           // DELETE /api/events/{id} - Delete event
});

// Reservation Routes (Protected - JWT authentication required)
Route::prefix('reservations')->middleware('jwt.auth')->group(function () {
    Route::post('/', [\App\Http\Controllers\ReservationController::class, 'store']);              // POST /api/reservations - Create reservation
    Route::post('/purchase', [\App\Http\Controllers\ReservationController::class, 'purchase']);    // POST /api/reservations/purchase - Purchase reservation
    Route::get('/events/{eventId}/available', [\App\Http\Controllers\ReservationController::class, 'getAvailableSeats']); // GET /api/reservations/events/{eventId}/available - Get available seats count
    Route::delete('/{id}', [\App\Http\Controllers\ReservationController::class, 'cancel']);       // DELETE /api/reservations/{id} - Cancel reservation
});

