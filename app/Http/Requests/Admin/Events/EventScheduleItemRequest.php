<?php

namespace App\Http\Requests\Admin\Events;

use App\Enums\ScheduleIconKey;
use App\Models\EventScheduleItem;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Alta (POST) y actualización parcial (PATCH) de una actividad.
 *
 * Horarios (civiles locales del evento):
 * - Sin `ends_next_day`, `end_time` debe ser posterior a `start_time`.
 * - Con `ends_next_day`, la actividad cruza la medianoche y `end_time`
 *   debe ser igual o anterior a `start_time` (duración ≤ 24 h).
 * - Una actividad que inicia después de medianoche usa la fecha del
 *   día siguiente en `scheduled_date`.
 * La ubicación asociada debe pertenecer al mismo evento.
 */
class EventScheduleItemRequest extends EventContentRequest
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
            'title' => [...$this->requiredOnCreate(), 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'event_location_id' => [
                'nullable',
                'integer',
                Rule::exists('event_locations', 'id')->where('event_id', $this->event()->getKey()),
            ],
            'scheduled_date' => ['nullable', 'date_format:Y-m-d'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'ends_next_day' => ['sometimes', 'boolean'],
            'icon_key' => ['nullable', Rule::enum(ScheduleIconKey::class)],
            'is_enabled' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Consistencia entre horas con los valores resultantes.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['start_time', 'end_time', 'ends_next_day'])) {
                    return;
                }

                $item = $this->route('scheduleItem');
                $current = $item instanceof EventScheduleItem ? $item : null;

                $start = $this->resultingValue('start_time', $current?->start_time);
                $end = $this->resultingValue('end_time', $current?->end_time);
                $endsNextDay = filter_var(
                    $this->resultingValue('ends_next_day', $current?->ends_next_day ?? false),
                    FILTER_VALIDATE_BOOLEAN,
                );

                if ($endsNextDay && blank($end)) {
                    $validator->errors()->add('end_time', __('validation.end_time_required_next_day'));

                    return;
                }

                if (blank($start) || blank($end)) {
                    return;
                }

                if (! $endsNextDay && $end <= $start) {
                    $validator->errors()->add('end_time', __('validation.end_time_after_start'));
                }

                if ($endsNextDay && $end > $start) {
                    $validator->errors()->add('end_time', __('validation.end_time_next_day'));
                }
            },
        ];
    }
}
