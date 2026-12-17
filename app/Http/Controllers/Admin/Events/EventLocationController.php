<?php

namespace App\Http\Controllers\Admin\Events;

use App\Actions\Events\ReorderEventItems;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Events\EventLocationRequest;
use App\Http\Requests\Admin\Events\ReorderEventItemsRequest;
use App\Http\Resources\EventLocationResource;
use App\Models\Event;
use App\Models\EventLocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Ubicaciones de un evento.
 *
 * Las rutas usan scoped bindings: `{location}` solo se resuelve dentro
 * de `$event->locations()`, por lo que un registro de otro evento
 * responde 404.
 */
class EventLocationController extends Controller
{
    /**
     * Agrega el registro al final del orden manual.
     */
    public function store(EventLocationRequest $request, Event $event): JsonResponse
    {
        $record = $event->locations()->make($request->validated());
        $record->forceFill(['sort_order' => ReorderEventItems::nextPosition($event->locations())])->save();

        return EventLocationResource::make($record->refresh())
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    /**
     * Actualización parcial.
     */
    public function update(EventLocationRequest $request, Event $event, EventLocation $location): EventLocationResource
    {
        $location->update($request->validated());

        return EventLocationResource::make($location->refresh());
    }

    /**
     * Elimina el registro del borrador.
     */
    public function destroy(Event $event, EventLocation $location): Response
    {
        Gate::authorize('update', $event);

        $location->delete();

        return response()->noContent();
    }

    /**
     * Guarda el orden manual completo.
     */
    public function reorder(ReorderEventItemsRequest $request, Event $event, ReorderEventItems $reorder): AnonymousResourceCollection
    {
        $reorder->handle($event->locations(), $request->orderedIdsFor($event->locations()));

        return EventLocationResource::collection($event->locations()->orderBy('sort_order')->orderBy('id')->get());
    }
}
