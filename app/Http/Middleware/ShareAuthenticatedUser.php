<?php

namespace App\Http\Middleware;

use App\Enums\Ability;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Comparte con Inertia la identidad mínima del usuario autenticado.
 *
 * Solo se aplica al área administrativa: las páginas públicas conservan
 * su lista mínima de props. Nunca se serializa el modelo completo.
 */
class ShareAuthenticatedUser
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            Inertia::share('auth', fn (): array => $this->authProps($user));
        }

        return $next($request);
    }

    /**
     * Campos permitidos del usuario y capacidades evaluadas por los Gates.
     *
     * @return array{user: array{id: int, name: string, role: string, roleLabel: string}, can: array<string, bool>}
     */
    protected function authProps(User $user): array
    {
        $capabilities = [];

        foreach (Ability::cases() as $ability) {
            $capabilities[$ability->value] = $user->can($ability->value);
        }

        return [
            'user' => [
                'id' => $user->getKey(),
                'name' => $user->name,
                'role' => $user->role->value,
                'roleLabel' => $user->role->label(),
            ],
            'can' => $capabilities,
        ];
    }
}
