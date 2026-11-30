<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContentItemApiController;
use App\Http\Controllers\Api\ReferenceApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    // Публічні маршрути автентифікації та читання
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/content-items', [ContentItemApiController::class, 'index']);
    Route::get('/content-items/{contentItem}', [ContentItemApiController::class, 'show']);

    Route::get('/tariffs', [ReferenceApiController::class, 'tariffs']);
    Route::get('/services', [ReferenceApiController::class, 'services']);
    Route::get('/categories', [ReferenceApiController::class, 'categories']);
    Route::get('/subscriptions', [ReferenceApiController::class, 'subscriptions']);

    // Захищені маршрути (вимагають Bearer-токен Sanctum)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/content-items', [ContentItemApiController::class, 'store']);
        Route::put('/content-items/{contentItem}', [ContentItemApiController::class, 'update']);
        Route::delete('/content-items/{contentItem}', [ContentItemApiController::class, 'destroy']);
    });
});
