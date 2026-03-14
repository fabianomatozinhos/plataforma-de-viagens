<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TravelOrderController;
use Illuminate\Support\Facades\Route;

/**
 * Registra as rotas da API para uma versao, preservando compatibilidade.
 */
$registerApiRoutes = function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);

        Route::middleware('auth:api')->group(function (): void {
            Route::get('me', [AuthController::class, 'me']);
            Route::post('logout', [AuthController::class, 'logout']);
            Route::patch('users/{userId}/promote-admin', [AuthController::class, 'promoteToAdmin']);
        });
    });

    Route::middleware('auth:api')->group(function (): void {
        Route::get('travel-orders', [TravelOrderController::class, 'index']);
        Route::post('travel-orders', [TravelOrderController::class, 'store']);
        Route::get('travel-orders/{travelOrder}', [TravelOrderController::class, 'show']);
        Route::patch('travel-orders/{travelOrder}/status', [TravelOrderController::class, 'updateStatus']);
        Route::get('notifications', [TravelOrderController::class, 'notifications']);
    });
};

$registerApiRoutes();

Route::prefix('v1')->group($registerApiRoutes);
