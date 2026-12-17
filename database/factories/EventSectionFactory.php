<?php

namespace Database\Factories;

use App\Enums\EventSectionKey;
use App\Models\Event;
use App\Models\EventSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventSection>
 */
class EventSectionFactory extends Factory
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
            'section_key' => EventSectionKey::Cover,
            'is_enabled' => true,
            'sort_order' => 0,
        ];
    }
}
