<?php

namespace App\Http\Controllers\Admin\Events;

use App\Actions\Events\SyncEventSections;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Events\UpdateEventSectionsRequest;
use App\Http\Resources\EventSectionResource;
use App\Models\Event;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Visibilidad y orden de las secciones.
 */
class EventSectionController extends Controller
{
    public function __construct(private SyncEventSections $syncSections) {}

    /**
     * Reemplaza la visibilidad y el orden de todas las secciones.
     */
    public function update(UpdateEventSectionsRequest $request, Event $event): AnonymousResourceCollection
    {
        $this->syncSections->apply($event, $request->sections());

        return $this->sections($event);
    }

    /**
     * Restablece la configuración predeterminada.
     */
    public function reset(Event $event): AnonymousResourceCollection
    {
        Gate::authorize('update', $event);

        $this->syncSections->reset($event);

        return $this->sections($event);
    }

    protected function sections(Event $event): AnonymousResourceCollection
    {
        return EventSectionResource::collection(
            $event->sections()->orderBy('sort_order')->orderBy('id')->get(),
        );
    }
}
