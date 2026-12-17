<?php

namespace App\Enums;

/**
 * Ciclo de vida de un evento.
 *
 * Fuente única de las transiciones: `canTransitionTo()` describe el
 * ciclo completo previsto y `isEnabledTarget()` limita qué destinos
 * pueden alcanzarse en la fase actual (EVENT-01: solo archivar y
 * restaurar a borrador). Publicar, pausar y finalizar quedan
 * modelados pero deshabilitados hasta la fase de publicación.
 */
enum EventStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Paused = 'paused';
    case Finished = 'finished';
    case Archived = 'archived';

    /**
     * Nombre del estado traducido al español.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Published => 'Publicado',
            self::Paused => 'Pausado',
            self::Finished => 'Finalizado',
            self::Archived => 'Archivado',
        };
    }

    /**
     * Estados a los que el ciclo de vida permite pasar desde este.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Published, self::Archived],
            self::Published => [self::Paused, self::Finished, self::Archived],
            self::Paused => [self::Published, self::Finished, self::Archived],
            self::Finished => [self::Archived],
            self::Archived => [self::Draft],
        };
    }

    /**
     * Determina si el ciclo de vida permite pasar al estado indicado.
     */
    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * Destinos habilitados en la fase actual.
     *
     * Ninguna operación puede llevar un evento a un estado que no esté
     * aquí, aunque el ciclo de vida lo contemple.
     */
    public function isEnabledTarget(): bool
    {
        return in_array($this, [self::Draft, self::Archived], true);
    }

    /**
     * Determina si el contenido del evento puede editarse.
     */
    public function isEditable(): bool
    {
        return $this === self::Draft;
    }
}
