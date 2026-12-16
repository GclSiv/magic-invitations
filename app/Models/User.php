<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Cuenta administrativa de la plataforma.
 *
 * `role`, `is_active` y `last_login_at` no son asignables masivamente:
 * solo se modifican de forma explícita con forceFill() desde código de
 * confianza (comando de superadministrador, inicio de sesión).
 *
 * @property UserRole $role
 * @property bool $is_active
 * @property Carbon|null $last_login_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Valores por defecto del modelo, sincronizados con la migración.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'collaborator',
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Normaliza un correo electrónico para almacenarlo y compararlo.
     */
    public static function normalizeEmail(string $email): string
    {
        return Str::lower(trim($email));
    }

    /**
     * Guarda siempre el correo normalizado.
     *
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => static::normalizeEmail($value),
        );
    }

    /**
     * Determina si la cuenta puede utilizarse.
     */
    public function isActive(): bool
    {
        return $this->is_active === true;
    }

    /**
     * Determina si la cuenta tiene el rol indicado.
     */
    public function hasRole(UserRole $role): bool
    {
        return $this->role === $role;
    }
}
