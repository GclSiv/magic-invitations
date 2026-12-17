<?php

namespace App\Http\Requests\Admin\Events;

use App\Rules\NoBankingDetails;

/**
 * Actualización parcial de textos y opciones funcionales.
 *
 * Los textos son texto plano: el frontend debe mostrarlos escapados
 * (interpolación de Vue), nunca con v-html.
 */
class UpdateEventSettingsRequest extends EventContentRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $message = ['sometimes', 'nullable', 'string', 'max:2000'];

        return [
            ...$this->protectedAttributeRules(),
            'welcome_message' => $message,
            'presentation_message' => $message,
            'farewell_message' => $message,
            'dress_code_title' => ['sometimes', 'nullable', 'string', 'max:160'],
            'dress_code_description' => $message,
            'dress_code_notes' => $message,
            'gift_message' => [...$message, new NoBankingDetails],
            'rsvp_message' => $message,
            'rsvp_enabled' => ['sometimes', 'boolean'],
            'allow_guest_messages' => ['sometimes', 'boolean'],
            'allow_song_requests' => ['sometimes', 'boolean'],
            'show_calendar' => ['sometimes', 'boolean'],
        ];
    }
}
