<?php

namespace App\Http\Controllers;

use App\Enums\Ability;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Portada pública de la plataforma.
 */
class HomeController extends Controller
{
    /**
     * Muestra la portada.
     *
     * Solo comparte un indicador booleano para elegir entre "Iniciar
     * sesión" y "Mi panel"; nunca datos del usuario. El panel vuelve a
     * autorizar la solicitud en el servidor.
     */
    public function __invoke(Request $request): Response
    {
        return Inertia::render('Public/Home', [
            'canAccessAdmin' => $request->user()?->can(Ability::AccessAdmin->value) ?? false,
        ]);
    }
}
