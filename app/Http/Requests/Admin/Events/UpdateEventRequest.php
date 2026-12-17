<?php

namespace App\Http\Requests\Admin\Events;

use App\Enums\EventType;
use App\Models\Event;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Actualización parcial de los datos generales de un borrador.
 *
 * Solo se modifican los campos enviados. La consistencia entre fechas
 * se comprueba con los valores resultantes (enviados o actuales).
 */
class UpdateEventRequest extends FormRequest
{
    use ProhibitsProtectedAttributes;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->event());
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
            ...StoreEventRequest::eventRules(),
            'type' => ['sometimes', 'required', Rule::enum(EventType::class)],
            'name' => ['sometimes', 'required', 'string', 'max:160'],
            'timezone' => ['sometimes', 'required', 'string', 'timezone:all'],
            'rsvp_deadline' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * Comprueba que la fecha límite no sea posterior al evento.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['event_date', 'rsvp_deadline'])) {
                    return;
                }

                $event = $this->event();
                $eventDate = $this->exists('event_date') ? $this->input('event_date') : $event->event_date?->format('Y-m-d');
                $deadline = $this->exists('rsvp_deadline') ? $this->input('rsvp_deadline') : $event->rsvp_deadline?->format('Y-m-d');

                if (is_string($eventDate) && is_string($deadline) && $deadline > $eventDate) {
                    $validator->errors()->add('rsvp_deadline', __('validation.before_or_equal', [
                        'attribute' => __('validation.attributes.rsvp_deadline'),
                        'date' => $eventDate,
                    ]));
                }
            },
        ];
    }

    /**
     * Evento autorizado de la ruta.
     */
    public function event(): Event
    {
        return $this->route('event');
    }
}
