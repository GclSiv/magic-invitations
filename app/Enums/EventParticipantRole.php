<?php

namespace App\Enums;

/**
 * Papel de una persona mencionada en el evento.
 *
 * Ningún papel es obligatorio: cada familia decide a quién menciona.
 */
enum EventParticipantRole: string
{
    case Celebrant = 'celebrant';
    case Father = 'father';
    case Mother = 'mother';
    case Godfather = 'godfather';
    case Godmother = 'godmother';
    case Bride = 'bride';
    case Groom = 'groom';
    case Host = 'host';
    case Custom = 'custom';

    /**
     * Nombre del papel traducido al español.
     */
    public function label(): string
    {
        return match ($this) {
            self::Celebrant => 'Festejado(a)',
            self::Father => 'Padre',
            self::Mother => 'Madre',
            self::Godfather => 'Padrino',
            self::Godmother => 'Madrina',
            self::Bride => 'Novia',
            self::Groom => 'Novio',
            self::Host => 'Anfitrión(a)',
            self::Custom => 'Papel personalizado',
        };
    }
}
