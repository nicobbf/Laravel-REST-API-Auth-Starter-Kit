<?php

use App\Http\Controllers\Api\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Api\Auth\EmailVerificationController;
use App\Http\Controllers\Api\Auth\PasswordController;
use App\Http\Controllers\Api\Auth\RegisterUserController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {

    // Authentication routes
    Route::post('/login', [AuthenticatedSessionController::class, 'login'])->middleware('throttle:5,1');
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthenticatedSessionController::class, 'logout']);
        Route::get('/me', [AuthenticatedSessionController::class, 'me']);
    });

    // Registration route
    Route::post('/register', RegisterUserController::class);

    // Password routes
    Route::post('/forgot-password', [PasswordController::class, 'forgotPassword']);
    Route::post('/reset-password', [PasswordController::class, 'resetPassword']);

    // Email verification routes
    // Email verification (signed URL — no auth token required, but user must be identified)
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verifyEmail'])
        ->middleware(['signed'])
        ->name('verification.verify');
    Route::post(
        '/email/verification-notification',
        [EmailVerificationController::class, 'resendVerification']
    )
        ->middleware(['auth:sanctum', 'throttle:6,1']);
});
