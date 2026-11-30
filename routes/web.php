<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ContentItemController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TariffController;
use App\Http\Controllers\WebAuthController;
use Illuminate\Support\Facades\Route;

// Головна сторінка застосунку
Route::get('/', fn () => view('home'))->name('home');

// Службовий ендпоінт перевірки стану системи
Route::get('/health', fn () => response()->json(['status' => 'OK', 'timestamp' => now()]));

// Маршрути автентифікації для гостей
Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login']);
    Route::get('/register', [WebAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register']);
});

Route::post('/logout', [WebAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Захищені маршрути зміни даних — реєструються ПЕРШИМИ,
// щоб /resource/create не перехоплювався параметром /resource/{id}
// (гостей перенаправить на /login)
Route::middleware('auth')->group(function () {
    Route::resource('tariffs', TariffController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
    Route::resource('services', ServiceController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
    Route::resource('categories', CategoryController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
    Route::resource('subscriptions', SubscriptionController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
    Route::resource('content-items', ContentItemController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
});

// Публічні маршрути перегляду сутностей
Route::resource('tariffs', TariffController::class)->only(['index', 'show']);
Route::resource('services', ServiceController::class)->only(['index', 'show']);
Route::resource('categories', CategoryController::class)->only(['index', 'show']);
Route::resource('subscriptions', SubscriptionController::class)->only(['index', 'show']);
Route::resource('content-items', ContentItemController::class)->only(['index', 'show']);
