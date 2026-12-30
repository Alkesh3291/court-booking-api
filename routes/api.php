<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\SlotController;
use Illuminate\Support\Facades\Route;

// Public Routes
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('auth.register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('auth.login');

Route::get('/slots', [SlotController::class, 'index'])->name('slots.index');

// Protected Routes

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');

    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');

    Route::post('/bookings/{bookingId}/cancel', [BookingController::class, 'cancel'])->whereNumber('bookingId')->name('bookings.cancel');
});
