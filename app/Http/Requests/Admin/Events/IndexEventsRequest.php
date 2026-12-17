<?php

namespace App\Http\Requests\Admin\Events;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros, búsqueda, orden y paginación del listado de eventos.
 *
 * El orden se elige de una lista cerrada: nunca se interpola una
 * columna recibida del cliente.
 */
class IndexEventsRequest extends FormRequest
{
    /**
     * Órdenes admitidos (clave pública → columna y dirección).
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const SORTS = [
        'event_date' => ['event_date', 'asc'],
        '-event_date' => ['event_date', 'desc'],
        'created_at' => ['created_at', 'asc'],
        '-created_at' => ['created_at', 'desc'],
        'name' => ['name', 'asc'],
    ];

    public const DEFAULT_PER_PAGE = 15;

    public const MAX_PER_PAGE = 50;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Event::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::enum(EventType::class)],
            'status' => ['nullable', Rule::enum(EventStatus::class)],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
