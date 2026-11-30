<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckEditorRole
{
    /**
     * Дозволяє операції модифікації контенту лише ролям editor/administrator.
     * Решта запитів проходять без обмежень (публічний перегляд).
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('get') && ! $request->isMethod('head')) {
            $role = $request->header('X-User-Role');

            if (! in_array($role, ['editor', 'administrator'], true)) {
                return response()->json([
                    'status' => 'access_denied',
                    'message' => 'Створення та редагування контент-матеріалів дозволено лише ролям editor та administrator.',
                ], 403);
            }
        }

        $response = $next($request);

        // Пост-обробка: новий/змінений матеріал передається на модерацію
        $response->headers->set('X-Moderation-Status', 'pending');

        return $response;
    }
}
