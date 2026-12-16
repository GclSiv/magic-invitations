<?php

namespace App\Enums;

/**
 * Capacidades globales registradas como Gates en AppServiceProvider.
 *
 * Los valores son los nombres de los Gates y las claves que se comparten
 * con Inertia en `auth.can`.
 */
enum Ability: string
{
    case AccessAdmin = 'access-admin';
    case ManagePlatform = 'manage-platform';
    case ManageOwnEvents = 'manage-own-events';
    case CollaborateOnEvents = 'collaborate-on-events';
    case ValidateEventPasses = 'validate-event-passes';

    /**
     * Roles que obtienen la capacidad mientras su cuenta esté activa.
     *
     * Colaboración y validación de pases dependerán de asignaciones por
     * evento que todavía no existen: hasta entonces solo el
     * superadministrador las obtiene.
     *
     * @return list<UserRole>
     */
    public function grantedRoles(): array
    {
        return match ($this) {
            self::AccessAdmin, self::ManageOwnEvents => [UserRole::SuperAdmin, UserRole::Organizer],
            self::ManagePlatform, self::CollaborateOnEvents, self::ValidateEventPasses => [UserRole::SuperAdmin],
        };
    }
}
