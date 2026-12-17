<?php

namespace Database\Factories;

use App\Enums\EventParticipantRole;
use App\Models\Event;
use App\Models\EventParticipant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Participantes ficticios (nunca datos familiares reales).
 *
 * @extends Factory<EventParticipant>
 */
class EventParticipantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'role' => EventParticipantRole::Host,
            'name' => fake()->name(),
            'custom_label' => null,
            'is_visible' => true,
            'sort_order' => 0,
        ];
    }
}
