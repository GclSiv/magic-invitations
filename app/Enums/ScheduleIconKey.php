<?php

namespace App\Enums;

/**
 * Identificadores permitidos de icono para el itinerario.
 *
 * La base de datos solo guarda la clave; el frontend la traduce a su
 * propio icono. Nunca se almacena SVG, HTML ni JavaScript.
 */
enum ScheduleIconKey: string
{
    case Ceremony = 'ceremony';
    case Reception = 'reception';
    case Dinner = 'dinner';
    case Toast = 'toast';
    case Waltz = 'waltz';
    case Dance = 'dance';
    case Music = 'music';
    case Cake = 'cake';
    case Photo = 'photo';
    case Gift = 'gift';
    case Surprise = 'surprise';
    case Transport = 'transport';
    case Party = 'party';
    case Farewell = 'farewell';
    case Generic = 'generic';

    /**
     * Descripción del icono traducida al español.
     */
    public function label(): string
    {
        return match ($this) {
            self::Ceremony => 'Ceremonia',
            self::Reception => 'Recepción',
            self::Dinner => 'Cena',
            self::Toast => 'Brindis',
            self::Waltz => 'Vals',
            self::Dance => 'Baile',
            self::Music => 'Música',
            self::Cake => 'Pastel',
            self::Photo => 'Fotografías',
            self::Gift => 'Regalos',
            self::Surprise => 'Sorpresa',
            self::Transport => 'Traslado',
            self::Party => 'Fiesta',
            self::Farewell => 'Despedida',
            self::Generic => 'Actividad',
        };
    }
}
