<?php

namespace Database\Factories;

use App\Enums\EventGiftOptionType;
use App\Models\Event;
use App\Models\EventGiftOption;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventGiftOption>
 */
class EventGiftOptionFactory extends Factory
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
            'type' => EventGiftOptionType::Envelope,
            'title' => 'Lluvia de sobres',
            'is_enabled' => true,
            'sort_order' => 0,
        ];
    }
}
