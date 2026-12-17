<?php

namespace App\Enums;

/**
 * Tipos de opción de regalo.
 */
enum EventGiftOptionType: string
{
    case GiftRegistry = 'gift_registry';
    case Envelope = 'envelope';
    case Wishlist = 'wishlist';
    case PhysicalGift = 'physical_gift';
    case Message = 'message';
    case Custom = 'custom';

    /**
     * Nombre del tipo traducido al español.
     */
    public function label(): string
    {
        return match ($this) {
            self::GiftRegistry => 'Mesa de regalos',
            self::Envelope => 'Lluvia de sobres',
            self::Wishlist => 'Lista de deseos',
            self::PhysicalGift => 'Regalo físico',
            self::Message => 'Mensaje',
            self::Custom => 'Opción personalizada',
        };
    }
}
