<?php

namespace App\Http\Controllers\Admin\Events;

use App\Actions\Events\ReorderEventItems;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Events\EventParticipantRequest;
use App\Http\Requests\Admin\Events\ReorderEventItemsRequest;
use App\Http\Resources\EventParticipantResource;
use App\Models\Event;
use App\Models\EventParticipant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Participantes de un evento.
 *
 * Las rutas usan scoped bindings: `{participant}` solo se resuelve dentro
 * de `$event->participants()`, por lo que un registro de otro evento
 * responde 404.
 */
class EventParticipantController extends Controller
{
    /**
     * Agrega el registro al final del orden manual.
     */
    public function store(EventParticipantRequest $request, Event $event): JsonResponse
    {
        $record = $event->participants()->make($request->validated());
        $record->forceFill(['sort_order' => ReorderEventItems::nextPosition($event->participants())])->save();

        return EventParticipantResource::make($record->refresh())
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    /**
     * Actualización parcial.
     */
    public function update(EventParticipantRequest $request, Event $event, EventParticipant $participant): EventParticipantResource
    {
        $participant->update($request->validated());

        return EventParticipantResource::make($participant->refresh());
    }

    /**
     * Elimina el registro del borrador.
     */
    public function destroy(Event $event, EventParticipant $participant): Response
    {
        Gate::authorize('update', $event);

        $participant->delete();

        return response()->noContent();
    }

    /**
     * Guarda el orden manual completo.
     */
    public function reorder(ReorderEventItemsRequest $request, Event $event, ReorderEventItems $reorder): AnonymousResourceCollection
    {
        $reorder->handle($event->participants(), $request->orderedIdsFor($event->participants()));

        return EventParticipantResource::collection($event->participants()->orderBy('sort_order')->orderBy('id')->get());
    }
}
