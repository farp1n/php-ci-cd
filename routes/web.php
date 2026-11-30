<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ContentItemController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TariffController;
use Illuminate\Support\Facades\Route;

// Стартова сторінка застосунку
Route::get('/', function () {
    return view('welcome');
});

// Службовий ендпоінт перевірки стану системи
Route::get('/health', fn () => response()->json(['status' => 'OK', 'timestamp' => now()]));

// Публічний каталог тарифів для абонентів
Route::prefix('tariffs')->name('tariffs.')->group(function () {
    Route::get('/', [TariffController::class, 'index'])->name('index');
    Route::get('/{id}', [TariffController::class, 'show'])->whereNumber('id')->name('show');
});

// Каталог додаткових послуг оператора
Route::prefix('services')->name('services.')->group(function () {
    Route::get('/', [ServiceController::class, 'index'])->name('index');
    Route::get('/{id}', [ServiceController::class, 'show'])->whereNumber('id')->name('show');
});

// Категорії контенту (дерево розділів CMS)
Route::prefix('categories')->name('categories.')->group(function () {
    Route::get('/', [CategoryController::class, 'index'])->name('index');
    Route::get('/{id}', [CategoryController::class, 'show'])->whereNumber('id')->name('show');
});

// Підписки абонентів на послуги
Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
    Route::get('/', [SubscriptionController::class, 'index'])->name('index');
    Route::get('/{id}', [SubscriptionController::class, 'show'])->whereNumber('id')->name('show');
});

// Керування контент-матеріалами CMS (новини, акції)
Route::prefix('content-items')->name('content-items.')->group(function () {
    Route::get('/', [ContentItemController::class, 'index'])->name('index');
    Route::post('/', [ContentItemController::class, 'store'])
        ->middleware('editor.role')
        ->name('store');
    Route::get('/{id}', [ContentItemController::class, 'show'])
        ->whereNumber('id')
        ->name('show');
    Route::put('/{id}', [ContentItemController::class, 'update'])
        ->middleware('editor.role')
        ->whereNumber('id')
        ->name('update');
    Route::delete('/{id}', [ContentItemController::class, 'destroy'])
        ->middleware('editor.role')
        ->whereNumber('id')
        ->name('destroy');
});
