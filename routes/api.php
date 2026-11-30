<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ContentItemApiController;
use App\Http\Controllers\Api\V1\ReferenceApiController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/user', UserController::class)->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    // Публічні маршрути автентифікації та читання
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    // Публічне читання контент-матеріалів (apiResource дозволяє
    // зареєструвати тільки безпечні методи index/show)
    Route::apiResource('content-items', ContentItemApiController::class)
        ->only(['index', 'show'])
        ->parameters(['content-items' => 'contentItem'])
        ->names('api.content-items.');

    Route::get('/tariffs', [ReferenceApiController::class, 'tariffs']);
    Route::get('/services', [ReferenceApiController::class, 'services']);
    Route::get('/categories', [ReferenceApiController::class, 'categories']);
    Route::get('/subscriptions', [ReferenceApiController::class, 'subscriptions']);

    // Захищені маршрути (вимагають Bearer-токен Sanctum)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::apiResource('content-items', ContentItemApiController::class)
            ->only(['store', 'update', 'destroy'])
            ->parameters(['content-items' => 'contentItem'])
            ->names('api.content-items.');
    });
});
