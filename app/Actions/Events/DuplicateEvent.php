<?php

namespace App\Actions\Events;

use App\Enums\EventSectionKey;
use App\Models\Event;
use App\Models\EventSection;
use App\Models\EventSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Duplica un evento como borrador independiente.
 *
 * Reglas:
 * - Nuevo UUID, nuevo slug, estado draft, published_at y archived_at
 *   en null. Propietario y creador: el usuario autorizado que duplica.
 * - Duplicación predeterminada (privada): solo tipo, zona horaria,
 *   opciones funcionales no sensibles y visibilidad/orden de secciones.
 *   El nombre es genérico y no incluye el nombre del evento original.
 * - Por selección explícita pueden copiarse ubicaciones (direcciones,
 *   coordenadas, referencias, enlaces, indicaciones), itinerario,
 *   regalos (con sus enlaces), mensajes y participantes.
 * - Nunca se copian: fecha y hora del evento, fecha límite de
 *   confirmación, capacidad, ni las fechas civiles de ubicaciones y
 *   actividades (pertenecen a la celebración original).
 * - Nunca se copian invitados, confirmaciones, QR, tokens,
 *   estadísticas, fotografías, dedicatorias, cartas ni accesos: esos
 *   módulos no forman parte de esta acción.
 * - Todo ocurre en una transacción: si una parte falla, no queda nada.
 */
class DuplicateEvent
{
    /**
     * Opciones predeterminadas de copia.
     *
     * @var array<string, bool>
     */
    public const DEFAULT_OPTIONS = [
        'include_settings' => true,
        'include_sections' => true,
        'include_locations' => false,
        'include_schedule' => false,
        'include_gifts' => false,
        'include_messages' => false,
        'include_participants' => false,
    ];

    public function __construct(private SyncEventSections $syncSections) {}

    /**
     * @param  array{name?: string|null, include_settings?: bool, include_sections?: bool, include_locations?: bool, include_schedule?: bool, include_gifts?: bool, include_messages?: bool, include_participants?: bool}  $options
     */
    public function handle(Event $source, User $actor, array $options = []): Event
    {
        $name = $options['name'] ?? null;
        $options = array_merge(self::DEFAULT_OPTIONS, array_intersect_key($options, self::DEFAULT_OPTIONS));
        $source->loadConfiguration();

        return DB::transaction(function () use ($source, $actor, $options, $name): Event {
            $copy = $this->copyEvent($source, $actor, $options, $name);

            $this->copySettings($source, $copy, $options);
            $this->copySections($source, $copy, $options);

            $locationMap = $options['include_locations'] ? $this->copyLocations($source, $copy) : [];

            if ($options['include_schedule']) {
                $this->copySchedule($source, $copy, $locationMap);
            }

            if ($options['include_gifts']) {
                $this->copyGifts($source, $copy);
            }

            if ($options['include_participants']) {
                $this->copyParticipants($source, $copy);
            }

            return $copy;
        });
    }

    /**
     * @param  array<string, bool>  $options
     */
    protected function copyEvent(Event $source, User $actor, array $options, ?string $name): Event
    {
        $name = filled($name) ? $name : 'Borrador duplicado ('.$source->type->label().')';

        $copy = new Event;
        $copy->fill([
            'type' => $source->type,
            'name' => $name,
            'timezone' => $source->timezone,
            'celebrant_name' => $options['include_participants'] ? $source->celebrant_name : null,
            'description' => $options['include_messages'] ? $source->description : null,
        ]);
        $copy->forceFill([
            'owner_id' => $actor->getKey(),
            'created_by' => $actor->getKey(),
            'slug' => Event::generateUniqueSlug($name),
        ]);
        $copy->save();

        return $copy;
    }

    /**
     * La configuración siempre existe (relación uno a uno); solo cambia
     * qué valores se heredan del origen.
     *
     * @param  array<string, bool>  $options
     */
    protected function copySettings(Event $source, Event $copy, array $options): void
    {
        $fields = [
            ...($options['include_settings'] ? EventSetting::OPTION_FIELDS : []),
            ...($options['include_messages'] ? EventSetting::MESSAGE_FIELDS : []),
        ];

        $values = $source->settings === null ? [] : $source->settings->only($fields);

        $copy->settings()->create($values);
    }

    /**
     * @param  array<string, bool>  $options
     */
    protected function copySections(Event $source, Event $copy, array $options): void
    {
        if (! $options['include_sections'] || $source->sections->isEmpty()) {
            $this->syncSections->reset($copy);

            return;
        }

        $sections = $source->sections
            ->map(fn (EventSection $section): array => [
                'key' => $section->section_key,
                'is_enabled' => $section->is_enabled,
            ])
            ->values()
            ->all();

        // Secciones agregadas después de crear el origen: al final, habilitadas.
        $present = array_map(fn (array $section): string => $section['key']->value, $sections);

        foreach (EventSectionKey::cases() as $key) {
            if (! in_array($key->value, $present, true)) {
                $sections[] = ['key' => $key, 'is_enabled' => true];
            }
        }

        $this->syncSections->apply($copy, $sections);
    }

    /**
     * @return array<int, int> Mapa id de origen → id de la copia.
     */
    protected function copyLocations(Event $source, Event $copy): array
    {
        $map = [];

        foreach ($source->locations as $location) {
            $new = $copy->locations()->make($location->only([
                'type', 'name', 'address', 'address_references', 'latitude', 'longitude',
                'google_maps_url', 'waze_url', 'location_time', 'instructions', 'is_enabled',
            ]));
            $new->forceFill(['sort_order' => $location->sort_order])->save();

            $map[$location->getKey()] = $new->getKey();
        }

        return $map;
    }

    /**
     * Reasigna cada actividad a la copia de su ubicación; si la ubicación
     * no se copió, la actividad queda sin ubicación.
     *
     * @param  array<int, int>  $locationMap
     */
    protected function copySchedule(Event $source, Event $copy, array $locationMap): void
    {
        foreach ($source->scheduleItems as $item) {
            $new = $copy->scheduleItems()->make($item->only([
                'title', 'description', 'start_time', 'end_time', 'ends_next_day', 'icon_key', 'is_enabled',
            ]));
            $new->forceFill([
                'event_location_id' => $locationMap[$item->event_location_id] ?? null,
                'sort_order' => $item->sort_order,
            ])->save();
        }
    }

    protected function copyGifts(Event $source, Event $copy): void
    {
        foreach ($source->giftOptions as $option) {
            $new = $copy->giftOptions()->make($option->only([
                'type', 'title', 'description', 'external_url', 'is_enabled',
            ]));
            $new->forceFill(['sort_order' => $option->sort_order])->save();
        }
    }

    protected function copyParticipants(Event $source, Event $copy): void
    {
        foreach ($source->participants as $participant) {
            $new = $copy->participants()->make($participant->only([
                'role', 'name', 'custom_label', 'is_visible',
            ]));
            $new->forceFill(['sort_order' => $participant->sort_order])->save();
        }
    }
}
