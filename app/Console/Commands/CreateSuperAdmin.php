<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Crea de forma interactiva una cuenta nueva de superadministrador.
 *
 * Nunca modifica ni eleva cuentas existentes y no acepta la contraseña
 * como argumento, para que no quede en el historial de la consola.
 */
#[Signature('magic:create-super-admin')]
#[Description('Crea interactivamente una cuenta nueva de superadministrador')]
class CreateSuperAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->laravel->isProduction() && ! confirm(
            label: 'Estás en PRODUCCIÓN. ¿Deseas crear una cuenta de superadministrador?',
            default: false,
        )) {
            $this->components->warn('Operación cancelada. No se creó ninguna cuenta.');

            return self::FAILURE;
        }

        $name = trim(text(label: 'Nombre completo', required: true));
        $email = User::normalizeEmail(text(label: 'Correo electrónico', required: true));
        $password = password(label: 'Contraseña (mínimo 12 caracteres)', required: true);
        $passwordConfirmation = password(label: 'Confirma la contraseña', required: true);

        $validator = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255'],
                'password' => ['required', 'string', 'confirmed', Password::defaults()],
            ],
            attributes: [
                'name' => 'nombre completo',
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($name, $email, $password): ?User {
            if (User::query()->whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->exists()) {
                return null;
            }

            $user = new User;
            $user->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => UserRole::SuperAdmin,
                'is_active' => true,
            ])->save();

            return $user;
        });

        if ($user === null) {
            $this->components->error('Ya existe una cuenta con ese correo. Este comando no modifica ni eleva cuentas existentes.');

            return self::FAILURE;
        }

        $this->components->info("Superadministrador creado: {$user->name} <{$user->email}>.");

        return self::SUCCESS;
    }
}
