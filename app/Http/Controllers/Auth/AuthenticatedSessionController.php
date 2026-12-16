<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Inicio y cierre de sesión administrativa mediante el guard web.
 */
class AuthenticatedSessionController extends Controller
{
    /**
     * Muestra el formulario de acceso.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    /**
     * Autentica la cuenta y regenera la sesión.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $user = $request->authenticate();

        $request->session()->regenerate();

        User::withoutTimestamps(fn () => $user->forceFill(['last_login_at' => now()])->saveQuietly());

        return redirect()->intended(route('admin.dashboard', absolute: false));
    }

    /**
     * Cierra la sesión, la invalida y regenera el token CSRF.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
