<?php

namespace App\Http\Requests\Admin\Events;

use App\Enums\EventSectionKey;
use Illuminate\Validation\Rule;

/**
 * Visibilidad y orden completos de las secciones.
 *
 * Se recibe la lista entera: cada clave exactamente una vez y su
 * posición define el orden. Claves duplicadas, desconocidas o
 * faltantes se rechazan.
 */
class UpdateEventSectionsRequest extends EventContentRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->protectedAttributeRules(),
            'sections' => ['required', 'array', 'list', 'size:'.count(EventSectionKey::cases())],
            'sections.*' => ['required', 'array:key,is_enabled'],
            'sections.*.key' => ['required', 'string', 'distinct', Rule::enum(EventSectionKey::class)],
            'sections.*.is_enabled' => ['required', 'boolean'],
        ];
    }

    /**
     * Secciones validadas en el formato de SyncEventSections.
     *
     * @return list<array{key: EventSectionKey, is_enabled: bool}>
     */
    public function sections(): array
    {
        return array_map(
            fn (array $section): array => [
                'key' => EventSectionKey::from($section['key']),
                'is_enabled' => filter_var($section['is_enabled'], FILTER_VALIDATE_BOOLEAN),
            ],
            array_values($this->validated('sections')),
        );
    }
}
