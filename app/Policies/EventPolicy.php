<?php

namespace App\Policies;

use App\Enums\Ability;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Autorización de la administración de eventos.
 *
 * - Superadministrador activo: todos los eventos.
 * - Organizador activo: solo los eventos de los que es propietario.
 * - Colaborador y recepcionista: sin acceso hasta que existan
 *   asignaciones por evento.
 * - Cuenta inactiva: sin acceso.
 *
 * Un evento ajeno responde 404 (denyAsNotFound) para no revelar que
 * existe. Las operaciones sobre registros hijos se autorizan con
 * `update` sobre el evento padre.
 */
class EventPolicy
{
    /**
     * Listar eventos (el listado se limita con Event::visibleTo).
     */
    public function viewAny(User $user): bool
    {
        return $user->can(Ability::ManageOwnEvents->value);
    }

    /**
     * Crear borradores propios.
     */
    public function create(User $user): bool
    {
        return $user->can(Ability::ManageOwnEvents->value);
    }

    /**
     * Consultar el detalle de un evento.
     */
    public function view(User $user, Event $event): Response
    {
        return $this->manages($user, $event)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Editar el contenido del evento y de sus registros hijos.
     */
    public function update(User $user, Event $event): Response
    {
        if (! $this->manages($user, $event)) {
            return Response::denyAsNotFound();
        }

        return $event->isEditable()
            ? Response::allow()
            : Response::deny('Solo se pueden editar eventos en borrador.');
    }

    /**
     * Archivar (la validez de la transición la decide Event::transitionTo).
     */
    public function archive(User $user, Event $event): Response
    {
        return $this->view($user, $event);
    }

    /**
     * Restaurar un evento archivado a borrador.
     */
    public function restore(User $user, Event $event): Response
    {
        return $this->view($user, $event);
    }

    /**
     * Duplicar como borrador propio.
     */
    public function duplicate(User $user, Event $event): Response
    {
        if (! $this->create($user)) {
            return Response::denyAsNotFound();
        }

        return $this->view($user, $event);
    }

    /**
     * Eliminación permanente: no existe en esta fase.
     */
    public function forceDelete(User $user, Event $event): bool
    {
        return false;
    }

    /**
     * Determina si el usuario administra el evento.
     */
    protected function manages(User $user, Event $event): bool
    {
        if (! $user->can(Ability::ManageOwnEvents->value)) {
            return false;
        }

        if ($user->hasRole(UserRole::SuperAdmin)) {
            return true;
        }

        return $user->hasRole(UserRole::Organizer) && $event->owner_id === $user->getKey();
    }
}
