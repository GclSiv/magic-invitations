<?php

namespace App\Http\Controllers\Admin\Events;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Support\Facades\Gate;

/**
 * Transiciones de estado habilitadas en esta fase.
 *
 * Cada operación es explícita y pasa por Event::transitionTo(); no
 * existe ninguna operación de publicación.
 */
class EventLifecycleController extends Controller
{
    /**
     * Archiva el evento.
     */
    public function archive(Event $event): EventResource
    {
        Gate::authorize('archive', $event);

        $event->transitionTo(EventStatus::Archived);
        $event->save();

        return EventResource::make($event->loadConfiguration());
    }

    /**
     * Restaura un evento archivado a borrador.
     */
    public function restore(Event $event): EventResource
    {
        Gate::authorize('restore', $event);

        $event->transitionTo(EventStatus::Draft);
        $event->save();

        return EventResource::make($event->loadConfiguration());
    }
}
