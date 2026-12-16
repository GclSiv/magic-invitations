<?php

namespace App\Enums;

/**
 * Roles globales de las cuentas administrativas.
 *
 * Un rol global nunca concede acceso automático a todos los eventos,
 * salvo el de superadministrador. Colaboración y recepción quedan
 * preparados para asignaciones por evento en fases posteriores.
 */
enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Organizer = 'organizer';
    case Collaborator = 'collaborator';
    case Receptionist = 'receptionist';

    /**
     * Rol asignado por defecto: el de menor privilegio global.
     */
    public static function leastPrivileged(): self
    {
        return self::Collaborator;
    }

    /**
     * Nombre del rol traducido al español para la interfaz.
     */
    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Superadministrador',
            self::Organizer => 'Organizador',
            self::Collaborator => 'Colaborador',
            self::Receptionist => 'Recepcionista',
        };
    }
}
