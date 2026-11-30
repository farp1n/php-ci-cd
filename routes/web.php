<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ContentItemController;
use App\Http\Controllers\DemoRoleController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TariffController;
use Illuminate\Support\Facades\Route;

// Головна сторінка застосунку
Route::get('/', fn () => view('home'))->name('home');

// Службовий ендпоінт перевірки стану системи
Route::get('/health', fn () => response()->json(['status' => 'OK', 'timestamp' => now()]));

// Демо-перемикач ролі для веб-інтерфейсу (тимчасово, до ЛР №8 — авторизація)
Route::get('/demo/role', DemoRoleController::class)->name('demo.role');

// Публічний каталог тарифів для абонентів
Route::resource('tariffs', TariffController::class)->middleware('editor.role');

// Каталог додаткових послуг оператора
Route::resource('services', ServiceController::class)->middleware('editor.role');

// Категорії контенту (дерево розділів CMS)
Route::resource('categories', CategoryController::class)->middleware('editor.role');

// Підписки абонентів на послуги (self-service: створює абонент)
Route::resource('subscriptions', SubscriptionController::class);

// Керування контент-матеріалами CMS (новини, акції)
Route::resource('content-items', ContentItemController::class)->middleware('editor.role');
