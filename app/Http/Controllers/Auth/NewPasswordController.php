<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Restablecimiento de contraseña con un token del Password Broker.
 */
class NewPasswordController extends Controller
{
    /**
     * Muestra el formulario para definir la nueva contraseña.
     */
    public function create(Request $request, string $token): Response
    {
        $email = $request->query('email');

        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => is_string($email) ? User::normalizeEmail($email) : '',
        ]);
    }

    /**
     * Restablece la contraseña de una cuenta activa.
     *
     * El broker valida vencimiento y token, y lo elimina tras usarlo.
     * Se rota el remember_token y se revocan las sesiones anteriores.
     *
     * @throws ValidationException
     */
    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        $status = Password::broker()->reset(
            [
                'email' => $request->string('email')->toString(),
                'password' => $request->string('password')->toString(),
                'password_confirmation' => $request->string('password_confirmation')->toString(),
                'token' => $request->string('token')->toString(),
                'is_active' => true,
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                $this->revokeStoredSessions($user);

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => __('passwords.invalid_link'),
            ]);
        }

        Inertia::flash('status', __('passwords.reset'));

        return redirect()->route('login');
    }

    /**
     * Elimina las sesiones almacenadas en base de datos de la cuenta.
     *
     * Para cualquier otro driver, el middleware auth.session cierra las
     * sesiones cuyo hash de contraseña ya no coincide.
     */
    protected function revokeStoredSessions(User $user): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $user->getAuthIdentifier())
            ->delete();
    }
}
