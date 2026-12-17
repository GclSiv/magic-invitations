<?php

namespace Database\Factories;

use App\Enums\EventLocationType;
use App\Models\Event;
use App\Models\EventLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Ubicaciones ficticias.
 *
 * @extends Factory<EventLocation>
 */
class EventLocationFactory extends Factory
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
            'type' => EventLocationType::Reception,
            'name' => 'Salón '.fake()->word(),
            'address' => fake()->streetAddress(),
            'is_enabled' => true,
            'sort_order' => 0,
        ];
    }

    /**
     * Ubicación del tipo indicado.
     */
    public function ofType(EventLocationType $type): static
    {
        return $this->state(fn (array $attributes) => ['type' => $type]);
    }

    /**
     * Ubicación sin dirección capturada.
     */
    public function withoutAddress(): static
    {
        return $this->state(fn (array $attributes) => ['address' => null]);
    }
}
