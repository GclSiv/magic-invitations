<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Fábrica de cuentas administrativas para pruebas.
 *
 * El estado por defecto es una cuenta activa con el rol de menor
 * privilegio. Cada perfil se obtiene con un estado explícito.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => UserRole::leastPrivileged(),
            'is_active' => true,
            'last_login_at' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Cuenta con el rol indicado.
     */
    public function withRole(UserRole $role): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => $role,
        ]);
    }

    /**
     * Superadministrador de la plataforma.
     */
    public function superAdmin(): static
    {
        return $this->withRole(UserRole::SuperAdmin);
    }

    /**
     * Organizador de eventos.
     */
    public function organizer(): static
    {
        return $this->withRole(UserRole::Organizer);
    }

    /**
     * Colaborador (sin asignaciones por evento todavía).
     */
    public function collaborator(): static
    {
        return $this->withRole(UserRole::Collaborator);
    }

    /**
     * Recepcionista (sin asignaciones por evento todavía).
     */
    public function receptionist(): static
    {
        return $this->withRole(UserRole::Receptionist);
    }

    /**
     * Cuenta desactivada.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
