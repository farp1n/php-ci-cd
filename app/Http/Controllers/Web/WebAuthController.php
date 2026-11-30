<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WebAuthController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            // Регенерація ID сесії для захисту від Session Fixation
            $request->session()->regenerate();

            return redirect()->intended(route('content-items.index'))
                ->with('success', 'Ви успішно увійшли в систему!');
        }

        throw ValidationException::withMessages([
            'email' => ['Надані облікові дані не збігаються з нашими записами.'],
        ]);
    }

    public function showRegisterForm(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role_id' => $this->subscriberRoleId(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('content-items.index')
            ->with('success', 'Реєстрацію успішно завершено!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'Ви вийшли із системи.');
    }

    /**
     * Нова реєстрація завжди отримує роль абонента.
     */
    private function subscriberRoleId(): ?int
    {
        return Role::firstOrCreate(
            ['slug' => 'subscriber'],
            ['name' => 'Абонент']
        )->id;
    }
}
