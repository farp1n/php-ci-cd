<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckEditorRole
{
    /**
     * Дозволяє операції модифікації контенту лише ролям editor/administrator.
     * Роль визначається з заголовка X-User-Role (JSON API) або зі сесії
     * (веб-форми; до впровадження авторизації у ЛР №8 виставляється демо-механізмом).
     * Публічний перегляд (GET/HEAD) не обмежується.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('get') || $request->isMethod('head')) {
            return $next($request);
        }

        $role = $request->header('X-User-Role')
            ?? $request->session()->get('cms_role', 'subscriber');

        if (! in_array($role, ['editor', 'administrator'], true)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'access_denied',
                    'message' => 'Створення та редагування контент-матеріалів дозволено лише ролям editor та administrator.',
                ], 403);
            }

            return redirect()->back()
                ->withInput()
                ->with('error', 'Створення та редагування контент-матеріалів дозволено лише ролям editor та administrator.');
        }

        $response = $next($request);

        // Пост-обробка: новий/змінений матеріал передається на модерацію
        $response->headers->set('X-Moderation-Status', 'pending');

        return $response;
    }
}
