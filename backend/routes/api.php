<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\TestPusherController;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'status' => 'Success',
        'message' => 'Welcome to virgosoft Api',
        'version' => '1.0.0',
    ], 200);
});

// Auth routes (public)
Route::post('/auth/login', [AuthController::class, 'login']);

// Protected routes (require authentication)
Route::middleware('auth:sanctum')->group(function () {
    // Broadcasting authentication for private channels
    Broadcast::routes();

    // Auth routes
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // User profile routes
    Route::get('/profile', [AuthController::class, 'getProfile']); // Get authenticated user profile

    // Order routes
    Route::prefix('orders')->group(function () {
        Route::get('/', [OrderController::class, 'index']); // Get authenticated user orders with filtering
        Route::post('/', [OrderController::class, 'store'])->middleware('throttle.orders'); // Create a new limit order (buy/sell)
        Route::post('/{order}/cancel', [OrderController::class, 'cancel']); // Cancel an open order
        Route::post('/match', [OrderController::class, 'matchOrders']); // Manually trigger order matching
    });
});

// Test routes (public for testing)
Route::get('/test-pusher-direct', [TestPusherController::class, 'testDirect']);
