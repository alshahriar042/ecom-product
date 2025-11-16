<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Middleware\JwtAuthenticate;
use App\Http\Middleware\CheckRole;
use Illuminate\Support\Facades\Route;

// Public routes
Route::prefix('v1')->group(function () {
    // Authentication routes
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);

    // Public product browsing
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/search', [ProductController::class, 'search']);
    Route::get('/products/{id}', [ProductController::class, 'show']);
});

// Protected routes
Route::prefix('v1')->middleware([JwtAuthenticate::class])->group(function () {
    // Auth routes
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Product management (Admin & Vendor)
    Route::middleware([CheckRole::class . ':admin,vendor'])->group(function () {
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{id}', [ProductController::class, 'update']);
        Route::delete('/products/{id}', [ProductController::class, 'destroy']);
        Route::post('/products/{id}/inventory', [ProductController::class, 'updateInventory']);
        Route::post('/products/{id}/variants', [ProductController::class, 'createVariant']);
        Route::post('/products/bulk-import', [ProductController::class, 'bulkImport']);
    });

    // Order management
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::post('/orders/{id}/cancel', [OrderController::class, 'cancel']);

    // Admin-only order management
    Route::middleware([CheckRole::class . ':admin'])->group(function () {
        Route::post('/orders/{id}/confirm', [OrderController::class, 'confirm']);
        Route::put('/orders/{id}/status', [OrderController::class, 'updateStatus']);
    });
});
