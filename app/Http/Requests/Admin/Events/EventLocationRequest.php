<?php

namespace App\Http\Requests\Admin\Events;

use App\Enums\EventLocationType;
use App\Models\EventLocation;
use App\Rules\AllowedUrlHost;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Alta (POST) y actualización parcial (PATCH) de una ubicación.
 *
 * Dirección, fecha y hora pueden quedar pendientes en el borrador.
 * Las coordenadas se guardan siempre en pareja y los enlaces de
 * navegación solo se aceptan por HTTPS y de dominios conocidos.
 */
class EventLocationRequest extends EventContentRequest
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
            'type' => [...$this->requiredOnCreate(), Rule::enum(EventLocationType::class)],
            'name' => ['nullable', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:500'],
            'address_references' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'decimal:0,7'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'decimal:0,7'],
            'google_maps_url' => ['nullable', 'string', 'max:2048', 'url:https', new AllowedUrlHost(AllowedUrlHost::GOOGLE_MAPS_HOSTS)],
            'waze_url' => ['nullable', 'string', 'max:2048', 'url:https', new AllowedUrlHost(AllowedUrlHost::WAZE_HOSTS)],
            'location_date' => ['nullable', 'date_format:Y-m-d'],
            'location_time' => ['nullable', 'date_format:H:i'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'is_enabled' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Las coordenadas resultantes deben quedar ambas capturadas o ambas vacías.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['latitude', 'longitude'])) {
                    return;
                }

                $location = $this->route('location');
                $current = $location instanceof EventLocation ? $location : null;

                $latitude = $this->resultingValue('latitude', $current?->latitude);
                $longitude = $this->resultingValue('longitude', $current?->longitude);

                if (blank($latitude) !== blank($longitude)) {
                    $validator->errors()->add(
                        blank($latitude) ? 'latitude' : 'longitude',
                        __('validation.coordinates_pair'),
                    );
                }
            },
        ];
    }
}
