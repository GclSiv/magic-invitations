<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Rules\FitsHashingLimit;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Valida y procesa un intento de inicio de sesión administrativo.
 */
class LoginRequest extends FormRequest
{
    /**
     * Intentos fallidos permitidos por minuto para cada correo e IP.
     */
    public const MAX_ATTEMPTS = 5;

    /**
     * Segundos de bloqueo una vez alcanzado el límite.
     */
    public const DECAY_SECONDS = 60;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', new FitsHashingLimit],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Normaliza el correo antes de validar.
     */
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge(['email' => User::normalizeEmail($email)]);
        }
    }

    /**
     * Intenta autenticar las credenciales.
     *
     * Solo las cuentas activas pueden autenticarse. Las credenciales
     * incorrectas, los correos inexistentes y las cuentas inactivas
     * reciben el mismo mensaje genérico.
     *
     * @throws ValidationException
     */
    public function authenticate(): User
    {
        $this->ensureIsNotRateLimited();

        $credentials = [
            'email' => $this->string('email')->toString(),
            'password' => $this->string('password')->toString(),
        ];

        $isAuthenticated = Auth::guard('web')->attemptWhen(
            $credentials,
            fn (User $user): bool => $user->isActive(),
            $this->boolean('remember'),
        );

        if (! $isAuthenticated) {
            RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        /** @var User $user */
        $user = Auth::guard('web')->user();

        return $user;
    }

    /**
     * Rechaza la solicitud si se superó el límite de intentos fallidos.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => (int) ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Clave del limitador: correo normalizado e IP.
     */
    public function throttleKey(): string
    {
        return Str::transliterate($this->string('email')->toString().'|'.$this->ip());
    }
}
