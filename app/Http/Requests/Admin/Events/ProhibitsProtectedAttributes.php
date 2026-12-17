<?php

namespace App\Http\Requests\Admin\Events;

/**
 * Rechaza (HTTP 422) cualquier intento de enviar campos que solo el
 * servidor controla: identificadores, propiedad, estado y fechas de
 * transición. Las transiciones tienen sus propias operaciones.
 */
trait ProhibitsProtectedAttributes
{
    /**
     * Campos que el cliente nunca puede enviar.
     *
     * @var list<string>
     */
    protected static array $protectedAttributes = [
        'id',
        'uuid',
        'slug',
        'event_id',
        'owner_id',
        'created_by',
        'status',
        'published_at',
        'archived_at',
        'sort_order',
    ];

    /**
     * @return array<string, list<string>>
     */
    protected function protectedAttributeRules(): array
    {
        return array_fill_keys(static::$protectedAttributes, ['prohibited']);
    }
}
