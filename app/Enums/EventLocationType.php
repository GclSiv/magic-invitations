<?php

namespace App\Enums;

/**
 * Tipos de ubicación de un evento.
 */
enum EventLocationType: string
{
    case Ceremony = 'ceremony';
    case Reception = 'reception';
    case Civil = 'civil';
    case AfterParty = 'after_party';
    case Custom = 'custom';

    /**
     * Nombre del tipo traducido al español.
     */
    public function label(): string
    {
        return match ($this) {
            self::Ceremony => 'Ceremonia',
            self::Reception => 'Recepción',
            self::Civil => 'Ceremonia civil',
            self::AfterParty => 'After party',
            self::Custom => 'Ubicación personalizada',
        };
    }
}
