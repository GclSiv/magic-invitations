<?php

namespace App\Http\Controllers\Admin\Events;

use App\Actions\Events\ReorderEventItems;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Events\EventScheduleItemRequest;
use App\Http\Requests\Admin\Events\ReorderEventItemsRequest;
use App\Http\Resources\EventScheduleItemResource;
use App\Models\Event;
use App\Models\EventScheduleItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Actividades del itinerario de un evento.
 *
 * Las rutas usan scoped bindings: `{scheduleItem}` solo se resuelve dentro
 * de `$event->scheduleItems()`, por lo que un registro de otro evento
 * responde 404.
 */
class EventScheduleItemController extends Controller
{
    /**
     * Agrega el registro al final del orden manual.
     */
    public function store(EventScheduleItemRequest $request, Event $event): JsonResponse
    {
        $record = $event->scheduleItems()->make($request->validated());
        $record->forceFill(['sort_order' => ReorderEventItems::nextPosition($event->scheduleItems())])->save();

        return EventScheduleItemResource::make($record->refresh())
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    /**
     * Actualización parcial.
     */
    public function update(EventScheduleItemRequest $request, Event $event, EventScheduleItem $scheduleItem): EventScheduleItemResource
    {
        $scheduleItem->update($request->validated());

        return EventScheduleItemResource::make($scheduleItem->refresh());
    }

    /**
     * Elimina el registro del borrador.
     */
    public function destroy(Event $event, EventScheduleItem $scheduleItem): Response
    {
        Gate::authorize('update', $event);

        $scheduleItem->delete();

        return response()->noContent();
    }

    /**
     * Guarda el orden manual completo.
     */
    public function reorder(ReorderEventItemsRequest $request, Event $event, ReorderEventItems $reorder): AnonymousResourceCollection
    {
        $reorder->handle($event->scheduleItems(), $request->orderedIdsFor($event->scheduleItems()));

        return EventScheduleItemResource::collection($event->scheduleItems()->orderBy('sort_order')->orderBy('id')->get());
    }
}
