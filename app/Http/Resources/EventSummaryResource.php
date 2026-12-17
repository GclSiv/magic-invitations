<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representación resumida de un evento para listados.
 *
 * Atributos explícitos: nunca se expone el id interno ni datos de
 * otros usuarios (solo el nombre del propietario, y solo al
 * superadministrador).
 *
 * @mixin Event
 */
class EventSummaryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'slug' => $this->slug,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'name' => $this->name,
            'celebrant_name' => $this->celebrant_name,
            'event_date' => $this->event_date?->format('Y-m-d'),
            'event_time' => $this->event_time,
            'timezone' => $this->timezone,
            'starts_at_utc' => $this->startsAt()?->toIso8601ZuluString(),
            'countdown' => $this->countdown(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'is_owner' => $this->owner_id === $request->user()?->getKey(),
            'owner' => $this->when(
                $request->user()?->hasRole(UserRole::SuperAdmin) === true && $this->relationLoaded('owner'),
                fn (): array => ['name' => $this->owner?->name],
            ),
            'archived_at' => $this->archived_at?->toIso8601ZuluString(),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'updated_at' => $this->updated_at?->toIso8601ZuluString(),
        ];
    }
}
