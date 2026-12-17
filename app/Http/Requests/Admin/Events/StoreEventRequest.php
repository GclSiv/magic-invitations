<?php

namespace App\Http\Requests\Admin\Events;

use App\Enums\EventType;
use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creación de un borrador.
 *
 * Solo el tipo y el nombre son obligatorios: el resto puede quedar
 * pendiente. Una hora desconocida se deja vacía, nunca como 00:00.
 */
class StoreEventRequest extends FormRequest
{
    use ProhibitsProtectedAttributes;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Event::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->protectedAttributeRules(),
            ...self::eventRules(),
            'type' => ['required', Rule::enum(EventType::class)],
            'name' => ['required', 'string', 'max:160'],
            'timezone' => ['sometimes', 'required', 'string', 'timezone:all'],
            'rsvp_deadline' => ['nullable', 'date_format:Y-m-d', Rule::when(
                fn (): bool => is_string($this->input('event_date')),
                ['before_or_equal:event_date'],
            )],
        ];
    }

    /**
     * Reglas compartidas por creación y actualización.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function eventRules(): array
    {
        return [
            'celebrant_name' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'event_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
            'event_time' => ['nullable', 'date_format:H:i'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }
}
