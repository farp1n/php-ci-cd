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

        // CSRF-захист активний для всіх веб-форм (директива @csrf);
        // у тестах VerifyCsrfToken автоматично пропускається
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
