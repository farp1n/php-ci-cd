<?php

use App\Http\Controllers\ContentItemController;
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
