<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;

const SUPER_ADMIN_PASSPHRASE = 'una frase larga para administrar';

/**
 * Ejecuta el comando respondiendo a cada pregunta.
 *
 * @param  array{name?: string, email?: string, password?: string, confirmation?: string}  $answers
 */
function runCreateSuperAdmin(array $answers = []): PendingCommand
{
    $answers = [
        'name' => 'Persona Administradora',
        'email' => 'admin@example.com',
        'password' => SUPER_ADMIN_PASSPHRASE,
        'confirmation' => SUPER_ADMIN_PASSPHRASE,
        ...$answers,
    ];

    return test()->artisan('magic:create-super-admin')
        ->expectsQuestion('Nombre completo', $answers['name'])
        ->expectsQuestion('Correo electrónico', $answers['email'])
        ->expectsQuestion('Contraseña (mínimo 12 caracteres)', $answers['password'])
        ->expectsQuestion('Confirma la contraseña', $answers['confirmation']);
}

test('it creates an active super admin with a hashed password', function () {
    runCreateSuperAdmin(['email' => '  Admin@Example.COM '])
        ->expectsOutputToContain('Superadministrador creado: Persona Administradora <admin@example.com>.')
        ->doesntExpectOutputToContain(SUPER_ADMIN_PASSPHRASE)
        ->assertSuccessful();

    $user = User::query()->sole();

    expect($user)
        ->name->toBe('Persona Administradora')
        ->email->toBe('admin@example.com')
        ->role->toBe(UserRole::SuperAdmin)
        ->is_active->toBeTrue()
        ->and($user->password)->not->toBe(SUPER_ADMIN_PASSPHRASE)
        ->and(Hash::check(SUPER_ADMIN_PASSPHRASE, $user->password))->toBeTrue();
});

test('it refuses an email that is already registered and leaves that account untouched', function () {
    $existing = User::factory()->collaborator()->create(['email' => 'admin@example.com']);
    $originalHash = $existing->password;

    runCreateSuperAdmin(['email' => 'ADMIN@example.com'])
        ->expectsOutputToContain('Ya existe una cuenta con ese correo')
        ->assertFailed();

    expect($existing->fresh())
        ->role->toBe(UserRole::Collaborator)
        ->password->toBe($originalHash)
        ->and(User::query()->count())->toBe(1);
});

test('it rejects passwords that break the policy without echoing them', function (array $answers, string $expectedError) {
    runCreateSuperAdmin($answers)
        ->expectsOutputToContain($expectedError)
        ->doesntExpectOutputToContain($answers['password'])
        ->assertFailed();

    expect(User::query()->exists())->toBeFalse();
})->with([
    'too short' => [
        ['password' => 'corta-11ch!', 'confirmation' => 'corta-11ch!'],
        'al menos 12 caracteres',
    ],
    'confirmation mismatch' => [
        ['password' => SUPER_ADMIN_PASSPHRASE, 'confirmation' => 'otra frase distinta de verdad'],
        'La confirmación de contraseña no coincide',
    ],
]);

test('it validates the name and email', function () {
    runCreateSuperAdmin(['email' => 'not-an-email'])
        ->expectsOutputToContain('debe ser una dirección de correo válida')
        ->assertFailed();

    expect(User::query()->exists())->toBeFalse();
});

test('it asks for explicit confirmation in production', function () {
    expect(User::query()->exists())->toBeFalse();

    $this->app['env'] = 'production';

    $this->artisan('magic:create-super-admin')
        ->expectsConfirmation('Estás en PRODUCCIÓN. ¿Deseas crear una cuenta de superadministrador?', 'no')
        ->expectsOutputToContain('Operación cancelada')
        ->assertFailed();

    expect(User::query()->exists())->toBeFalse();
});

test('it does not accept the password as a console argument or option', function () {
    $definition = Artisan::all()['magic:create-super-admin']->getDefinition();

    expect($definition->getArguments())->toBeEmpty()
        ->and($definition->hasOption('password'))->toBeFalse();
});
