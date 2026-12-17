<?php

namespace Database\Factories;

use App\Actions\Events\SyncEventSections;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Fábrica de eventos con datos ficticios.
 *
 * Por defecto crea un borrador de un organizador nuevo, sin
 * configuración ni secciones. `withDefaultConfiguration()` agrega la
 * configuración y las secciones predeterminadas como lo hace la
 * creación real de borradores.
 *
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Evento de prueba '.fake()->unique()->numberBetween(1, 999999);

        return [
            'uuid' => (string) Str::uuid7(),
            'owner_id' => User::factory()->organizer(),
            'created_by' => fn (array $attributes) => $attributes['owner_id'],
            'type' => EventType::Birthday,
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'celebrant_name' => null,
            'description' => null,
            'event_date' => null,
            'event_time' => null,
            'timezone' => Event::DEFAULT_TIMEZONE,
            'status' => EventStatus::Draft,
            'capacity' => null,
            'rsvp_deadline' => null,
            'published_at' => null,
            'archived_at' => null,
        ];
    }

    /**
     * Evento perteneciente al usuario indicado.
     */
    public function ownedBy(User $owner): static
    {
        return $this->state(fn (array $attributes) => [
            'owner_id' => $owner->getKey(),
            'created_by' => $owner->getKey(),
        ]);
    }

    /**
     * Evento con los datos generales capturados (ficticios).
     */
    public function withGeneralInformation(): static
    {
        return $this->state(fn (array $attributes) => [
            'celebrant_name' => 'Festejada Ficticia',
            'event_date' => '2030-05-18',
            'event_time' => '19:30',
            'rsvp_deadline' => '2030-05-01',
        ]);
    }

    /**
     * Evento archivado.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EventStatus::Archived,
            'archived_at' => now(),
        ]);
    }

    /**
     * Evento con estado arbitrario (solo para preparar pruebas).
     */
    public function withStatus(EventStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }

    /**
     * Crea también la configuración y las secciones predeterminadas.
     */
    public function withDefaultConfiguration(): static
    {
        return $this->afterCreating(function (Event $event): void {
            $event->settings()->create();
            app(SyncEventSections::class)->reset($event);
        });
    }
}
