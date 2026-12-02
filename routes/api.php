<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingApiController;
use App\Http\Controllers\Api\PaymentApiController;
use App\Http\Controllers\Api\StationApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    // Password reset (public, rate limited because a 6 digit code can be guessed)
    Route::post('/forgot-password', [AccountController::class, 'forgotPassword'])->middleware('throttle:5,15');
    Route::post('/reset-password', [AccountController::class, 'resetPassword'])->middleware('throttle:5,15');

    Route::middleware(['auth:sanctum', 'driver'])->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::put('/profile', [AccountController::class, 'updateProfile']);
        Route::put('/password', [AccountController::class, 'changePassword'])->middleware('throttle:5,15');

        Route::get('/stations', [StationApiController::class, 'index']);
        Route::get('/stations/{id}', [StationApiController::class, 'show']);
Route::get('/stations/{id}/availability', [StationApiController::class, 'availability']);
        Route::get('/bookings', [BookingApiController::class, 'index']);
        Route::post('/bookings', [BookingApiController::class, 'store']);
        Route::post('/bookings/{id}/cancel', [BookingApiController::class, 'cancel']);
        Route::post('/bookings/{id}/pay', [PaymentApiController::class, 'start'])->middleware('throttle:10,1');
        Route::get('/payments/{reference}', [PaymentApiController::class, 'status']);
    });
});