<?php

use App\Http\Middleware\CheckEditorRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Аліас middleware для перевірки ролі редактора/адміністратора CMS
        $middleware->alias([
            'editor.role' => CheckEditorRole::class,
        ]);

        // Тимчасове виключення CSRF для JSON-ендпоінтів (тестування через cURL/Postman);
        // для Blade-форм у ЛР №7 захист @csrf залишиться активним
        $middleware->validateCsrfTokens(except: [
            'content-items',
            'content-items/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
