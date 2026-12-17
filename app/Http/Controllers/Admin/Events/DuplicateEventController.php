<?php

namespace App\Http\Controllers\Admin\Events;

use App\Actions\Events\DuplicateEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Events\DuplicateEventRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\JsonResponse;

/**
 * Duplica un evento como borrador propio.
 */
class DuplicateEventController extends Controller
{
    public function __invoke(DuplicateEventRequest $request, Event $event, DuplicateEvent $duplicate): JsonResponse
    {
        $copy = $duplicate->handle($event, $request->user(), $request->options());

        return EventResource::make($copy->loadConfiguration())
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }
}
