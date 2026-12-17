<?php

namespace App\Actions\Events;

use App\Enums\EventSectionKey;
use App\Models\Event;
use App\Models\EventSection;
use Illuminate\Support\Facades\DB;

/**
 * Único punto de escritura de la visibilidad y el orden de secciones.
 */
class SyncEventSections
{
    /**
     * Restablece todas las secciones a la configuración predeterminada:
     * todas habilitadas y en el orden de App\Enums\EventSectionKey.
     */
    public function reset(Event $event): void
    {
        $this->apply($event, array_map(
            fn (EventSectionKey $key): array => ['key' => $key, 'is_enabled' => true],
            EventSectionKey::cases(),
        ));
    }

    /**
     * Guarda la visibilidad y el orden recibidos.
     *
     * La lista debe contener cada clave exactamente una vez (lo garantiza
     * UpdateEventSectionsRequest); su posición define `sort_order`.
     *
     * @param  list<array{key: EventSectionKey, is_enabled: bool}>  $sections
     */
    public function apply(Event $event, array $sections): void
    {
        DB::transaction(function () use ($event, $sections): void {
            $existing = $event->sections()->get()->keyBy(
                fn (EventSection $section): string => $section->section_key->value,
            );

            foreach (array_values($sections) as $position => $section) {
                $model = $existing->get($section['key']->value) ?? new EventSection;

                $model->forceFill([
                    'event_id' => $event->getKey(),
                    'section_key' => $section['key'],
                    'is_enabled' => $section['is_enabled'],
                    'sort_order' => $position,
                ])->save();
            }
        });

        $event->unsetRelation('sections');
    }
}
