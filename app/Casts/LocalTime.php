<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Hora civil local ("HH:MM") sin fecha ni zona horaria.
 *
 * MySQL devuelve las columnas TIME como "HH:MM:SS" y SQLite devuelve el
 * texto guardado. Este cast normaliza ambas a "HH:MM" al leer y guarda
 * siempre "HH:MM:00". NULL significa hora desconocida y se conserva.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
class LocalTime implements CastsAttributes
{
    /**
     * Cast the given value.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return substr((string) $value, 0, 5);
    }

    /**
     * Prepare the given value for storage.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return substr((string) $value, 0, 5).':00';
    }
}
