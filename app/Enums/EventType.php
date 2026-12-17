<?php

namespace App\Enums;

/**
 * Tipos de celebración que admite la plataforma.
 *
 * El tipo solo clasifica el evento: ninguna regla de negocio depende de
 * un evento concreto ni de sus datos.
 */
enum EventType: string
{
    case Quinceanera = 'quinceanera';
    case Wedding = 'wedding';
    case Birthday = 'birthday';
    case Baptism = 'baptism';
    case Graduation = 'graduation';
    case Anniversary = 'anniversary';
    case BabyShower = 'baby_shower';
    case Custom = 'custom';

    /**
     * Nombre del tipo traducido al español.
     */
    public function label(): string
    {
        return match ($this) {
            self::Quinceanera => 'XV años',
            self::Wedding => 'Boda',
            self::Birthday => 'Cumpleaños',
            self::Baptism => 'Bautizo',
            self::Graduation => 'Graduación',
            self::Anniversary => 'Aniversario',
            self::BabyShower => 'Baby shower',
            self::Custom => 'Evento personalizado',
        };
    }
}
