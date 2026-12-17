<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventScheduleItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventScheduleItem>
 */
class EventScheduleItemFactory extends Factory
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
            'event_location_id' => null,
            'title' => 'Actividad '.fake()->word(),
            'start_time' => '20:00',
            'is_enabled' => true,
            'sort_order' => 0,
        ];
    }
}
