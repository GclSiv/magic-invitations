<?php

namespace App\Http\Resources;

use App\Models\EventLocation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin EventLocation
 */
class EventLocationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'name' => $this->name,
            'address' => $this->address,
            'address_references' => $this->address_references,
            'latitude' => $this->latitude === null ? null : (float) $this->latitude,
            'longitude' => $this->longitude === null ? null : (float) $this->longitude,
            'google_maps_url' => $this->google_maps_url,
            'waze_url' => $this->waze_url,
            'location_date' => $this->location_date?->format('Y-m-d'),
            'location_time' => $this->location_time,
            'instructions' => $this->instructions,
            'is_enabled' => $this->is_enabled,
            'sort_order' => $this->sort_order,
        ];
    }
}
