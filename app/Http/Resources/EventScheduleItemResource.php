<?php

namespace App\Http\Resources;

use App\Models\EventScheduleItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin EventScheduleItem
 */
class EventScheduleItemResource extends JsonResource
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
            'event_location_id' => $this->event_location_id,
            'title' => $this->title,
            'description' => $this->description,
            'scheduled_date' => $this->scheduled_date?->format('Y-m-d'),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'ends_next_day' => $this->ends_next_day,
            'end_date' => $this->endDate()?->format('Y-m-d'),
            'icon_key' => $this->icon_key?->value,
            'is_enabled' => $this->is_enabled,
            'sort_order' => $this->sort_order,
        ];
    }
}
