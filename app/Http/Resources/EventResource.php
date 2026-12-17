<?php

namespace App\Http\Resources;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Http\Request;

/**
 * Detalle completo de un evento con su configuración y registros hijos.
 *
 * `permissions` refleja la policy para que la interfaz muestre u oculte
 * acciones; la autorización real siempre se aplica en el servidor.
 *
 * @mixin Event
 */
class EventResource extends EventSummaryResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::toArray($request),
            'description' => $this->description,
            'capacity' => $this->capacity,
            'rsvp_deadline' => $this->rsvp_deadline?->format('Y-m-d'),
            'published_at' => $this->published_at?->toIso8601ZuluString(),
            'settings' => EventSettingsResource::make($this->whenLoaded('settings')),
            'sections' => EventSectionResource::collection($this->whenLoaded('sections')),
            'locations' => EventLocationResource::collection($this->whenLoaded('locations')),
            'participants' => EventParticipantResource::collection($this->whenLoaded('participants')),
            'schedule_items' => EventScheduleItemResource::collection($this->whenLoaded('scheduleItems')),
            'gift_options' => EventGiftOptionResource::collection($this->whenLoaded('giftOptions')),
            'permissions' => [
                'update' => $user?->can('update', $this->resource) ?? false,
                'archive' => ($user?->can('archive', $this->resource) ?? false)
                    && $this->status->canTransitionTo(EventStatus::Archived),
                'restore' => ($user?->can('restore', $this->resource) ?? false)
                    && $this->status->canTransitionTo(EventStatus::Draft),
                'duplicate' => $user?->can('duplicate', $this->resource) ?? false,
                'publish' => false,
            ],
        ];
    }
}
