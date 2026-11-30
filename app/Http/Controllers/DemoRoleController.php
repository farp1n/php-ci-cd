<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Тимчасовий демо-механізм вибору ролі для веб-інтерфейсу.
 * До впровадження повноцінної авторизації (ЛР №8) роль зберігається
 * у сесії та перевіряється middleware CheckEditorRole.
 */
class DemoRoleController extends Controller
{
    private const ALLOWED_ROLES = ['subscriber', 'editor', 'administrator'];

    public function __invoke(Request $request): RedirectResponse
    {
        $role = $request->query('role', 'subscriber');

        abort_unless(in_array($role, self::ALLOWED_ROLES, true), 404);

        $request->session()->put('cms_role', $role);

        return redirect()->back();
    }
}
