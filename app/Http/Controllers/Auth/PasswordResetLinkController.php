<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Solicitud de enlaces de recuperación mediante el Password Broker.
 */
class PasswordResetLinkController extends Controller
{
    /**
     * Muestra el formulario de recuperación.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    /**
     * Envía el enlace solo a cuentas activas.
     *
     * La respuesta es idéntica exista o no la cuenta, para no revelar
     * qué correos están registrados.
     */
    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        Password::broker()->sendResetLink([
            'email' => $request->string('email')->toString(),
            'is_active' => true,
        ]);

        return Inertia::flash('status', __('passwords.sent_generic'))->back();
    }
}
