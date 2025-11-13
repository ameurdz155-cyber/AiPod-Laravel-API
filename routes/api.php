<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\CreditController;
use App\Http\Controllers\Api\ImageController;

// Version 1 API Routes
Route::prefix('v1')->group(function () {
    // Public routes
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    // Protected routes (require authentication)
    Route::middleware('auth:sanctum')->group(function () {
        // Auth routes
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::get('/user', function (Request $request) {
            return $request->user();
        });

        // User routes (Admin only)
        Route::get('/users', [UserController::class, 'index']);

        // Credit routes
        Route::prefix('credits')->group(function () {
            Route::get('/balance', [CreditController::class, 'balance']);
            Route::post('/add', [CreditController::class, 'add']); // Admin only
            Route::post('/deduct', [CreditController::class, 'deduct']);
        });

        // Image generation routes
        Route::prefix('images')->group(function () {
            Route::post('/generate', [ImageController::class, 'generate']);
            Route::post('/edit', [ImageController::class, 'edit']); // Gemini image editing
            Route::post('/edit-mask', [ImageController::class, 'editWithMask']); // Imagen mask-based editing
            Route::post('/upscale', [ImageController::class, 'upscale']); // Imagen upscaling
            Route::get('/settings', [ImageController::class, 'settings']);
            Route::get('/logs', [ImageController::class, 'logs']); // Get user's generation logs
            Route::get('/logs/{id}', [ImageController::class, 'logDetail']); // Get specific log details
        });
    });
});
