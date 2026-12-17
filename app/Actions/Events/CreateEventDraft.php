<?php

namespace App\Actions\Events;

use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Crea un evento en borrador con su configuración predeterminada.
 *
 * Propietario y creador se toman del usuario autenticado; UUID y slug
 * se generan en el servidor. Ningún dato del cliente decide estos
 * campos.
 */
class CreateEventDraft
{
    public function __construct(private SyncEventSections $syncSections) {}

    /**
     * @param  array<string, mixed>  $attributes  Datos validados por StoreEventRequest.
     */
    public function handle(User $user, array $attributes): Event
    {
        return DB::transaction(function () use ($user, $attributes): Event {
            $event = new Event;
            $event->fill($attributes);
            $event->forceFill([
                'owner_id' => $user->getKey(),
                'created_by' => $user->getKey(),
                'slug' => Event::generateUniqueSlug($event->name),
            ]);
            $event->save();

            $event->settings()->create();
            $this->syncSections->reset($event);

            return $event;
        });
    }
}
