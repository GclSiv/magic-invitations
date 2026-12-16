<?php

namespace App\Providers;

use App\Enums\Ability;
use App\Models\User;
use App\Rules\FitsHashingLimit;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureAuthorization();
        $this->configurePasswordPolicy();
        $this->configureRateLimiting();
    }

    /**
     * Registra un Gate por cada capacidad global.
     *
     * No se usa Gate::before: cada capacidad exige una cuenta activa y un
     * rol concedido de forma explícita en App\Enums\Ability.
     */
    protected function configureAuthorization(): void
    {
        foreach (Ability::cases() as $ability) {
            Gate::define(
                $ability->value,
                fn (User $user): bool => $user->isActive()
                    && in_array($user->role, $ability->grantedRoles(), true),
            );
        }
    }

    /**
     * Política de contraseñas: mínimo 12 caracteres, frases permitidas y
     * sin truncamiento silencioso por el límite del algoritmo de hash.
     */
    protected function configurePasswordPolicy(): void
    {
        Password::defaults(fn (): Password => Password::min(12)->rules([new FitsHashingLimit]));
    }

    /**
     * Límites para la recuperación de contraseña.
     *
     * El inicio de sesión se limita en App\Http\Requests\Auth\LoginRequest
     * para contar únicamente los intentos fallidos.
     */
    protected function configureRateLimiting(): void
    {
        $tooManyRequests = fn (): mixed => back()->withErrors([
            'email' => __('passwords.throttled'),
        ]);

        RateLimiter::for('password-reset-link', function (Request $request) use ($tooManyRequests): array {
            $email = $request->input('email');
            $normalizedEmail = is_string($email) ? User::normalizeEmail($email) : '';

            return [
                Limit::perMinute(5)
                    ->by(Str::transliterate($normalizedEmail.'|'.$request->ip()))
                    ->response($tooManyRequests),
                Limit::perMinute(20)->by($request->ip())->response($tooManyRequests),
            ];
        });

        RateLimiter::for('password-reset', fn (Request $request): Limit => Limit::perMinute(10)
            ->by($request->ip())
            ->response($tooManyRequests));
    }
}
