<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TestPusherController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'status' => 'Success',
        'message' => 'Welcome to Pimono Api',
        'version' => '1.0.0',
    ], 200);
});

// Auth routes (public)
Route::post('/auth/login', [AuthController::class, 'login']);

// Protected routes (require authentication)
Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    
    // User profile routes
    Route::get('/user/profile', [AuthController::class, 'getProfile']); // Get authenticated user profile
    
    // Transaction routes
    Route::prefix('transactions')->group(function () {
        Route::get('/', [TransactionController::class, 'index']); // Get authenticated user transactions
        Route::post('/', [TransactionController::class, 'makePayment'])->middleware('throttle.transactions'); // Make a payment
        Route::post('/verify-account', [TransactionController::class, 'verifyWalletAccount']); // Verify wallet account
        Route::post('/test-broadcast', [TransactionController::class, 'testBroadcast']); // Test broadcast functionality
    });
});

// Test routes (public for testing)
Route::get('/test-pusher-direct', [TestPusherController::class, 'testDirect']);
