<?php

namespace App\Http\Resources;

use App\Models\EventSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin EventSetting
 */
class EventSettingsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'welcome_message' => $this->welcome_message,
            'presentation_message' => $this->presentation_message,
            'farewell_message' => $this->farewell_message,
            'dress_code_title' => $this->dress_code_title,
            'dress_code_description' => $this->dress_code_description,
            'dress_code_notes' => $this->dress_code_notes,
            'gift_message' => $this->gift_message,
            'rsvp_message' => $this->rsvp_message,
            'rsvp_enabled' => $this->rsvp_enabled,
            'allow_guest_messages' => $this->allow_guest_messages,
            'allow_song_requests' => $this->allow_song_requests,
            'show_calendar' => $this->show_calendar,
        ];
    }
}
