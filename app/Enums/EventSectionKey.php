<?php

namespace App\Enums;

/**
 * Secciones de una invitación.
 *
 * `event_sections` es la única fuente de verdad sobre qué secciones se
 * muestran y en qué orden. El orden de los casos es el predeterminado.
 * Agregar una sección futura solo requiere un caso nuevo: los eventos
 * existentes la recibirán al restablecer o al sincronizar sus secciones.
 */
enum EventSectionKey: string
{
    case Envelope = 'envelope';
    case Cover = 'cover';
    case Presentation = 'presentation';
    case Countdown = 'countdown';
    case Family = 'family';
    case Ceremony = 'ceremony';
    case Reception = 'reception';
    case Locations = 'locations';
    case Schedule = 'schedule';
    case DressCode = 'dress_code';
    case Gifts = 'gifts';
    case Rsvp = 'rsvp';
    case Farewell = 'farewell';

    /**
     * Nombre de la sección traducido al español.
     */
    public function label(): string
    {
        return match ($this) {
            self::Envelope => 'Sobre',
            self::Cover => 'Portada',
            self::Presentation => 'Presentación',
            self::Countdown => 'Cuenta regresiva',
            self::Family => 'Familia',
            self::Ceremony => 'Ceremonia',
            self::Reception => 'Recepción',
            self::Locations => 'Ubicaciones',
            self::Schedule => 'Itinerario',
            self::DressCode => 'Código de vestimenta',
            self::Gifts => 'Regalos',
            self::Rsvp => 'Confirmación de asistencia',
            self::Farewell => 'Despedida',
        };
    }

    /**
     * Posición predeterminada (base cero) según el orden de los casos.
     */
    public function defaultSortOrder(): int
    {
        return array_search($this, self::cases(), true);
    }
}
