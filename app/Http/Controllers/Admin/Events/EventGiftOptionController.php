<?php

namespace App\Http\Controllers\Admin\Events;

use App\Actions\Events\ReorderEventItems;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Events\EventGiftOptionRequest;
use App\Http\Requests\Admin\Events\ReorderEventItemsRequest;
use App\Http\Resources\EventGiftOptionResource;
use App\Models\Event;
use App\Models\EventGiftOption;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Opciones de regalo de un evento.
 *
 * Las rutas usan scoped bindings: `{giftOption}` solo se resuelve dentro
 * de `$event->giftOptions()`, por lo que un registro de otro evento
 * responde 404.
 */
class EventGiftOptionController extends Controller
{
    /**
     * Agrega el registro al final del orden manual.
     */
    public function store(EventGiftOptionRequest $request, Event $event): JsonResponse
    {
        $record = $event->giftOptions()->make($request->validated());
        $record->forceFill(['sort_order' => ReorderEventItems::nextPosition($event->giftOptions())])->save();

        return EventGiftOptionResource::make($record->refresh())
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    /**
     * Actualización parcial.
     */
    public function update(EventGiftOptionRequest $request, Event $event, EventGiftOption $giftOption): EventGiftOptionResource
    {
        $giftOption->update($request->validated());

        return EventGiftOptionResource::make($giftOption->refresh());
    }

    /**
     * Elimina el registro del borrador.
     */
    public function destroy(Event $event, EventGiftOption $giftOption): Response
    {
        Gate::authorize('update', $event);

        $giftOption->delete();

        return response()->noContent();
    }

    /**
     * Guarda el orden manual completo.
     */
    public function reorder(ReorderEventItemsRequest $request, Event $event, ReorderEventItems $reorder): AnonymousResourceCollection
    {
        $reorder->handle($event->giftOptions(), $request->orderedIdsFor($event->giftOptions()));

        return EventGiftOptionResource::collection($event->giftOptions()->orderBy('sort_order')->orderBy('id')->get());
    }
}
