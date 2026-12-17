<?php

namespace App\Http\Controllers\Admin\Events;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\EventReadinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Progreso de preparación del evento (calculado, nunca almacenado).
 */
class EventReadinessController extends Controller
{
    public function __invoke(Event $event, EventReadinessService $readiness): JsonResponse
    {
        Gate::authorize('view', $event);

        return response()->json(['data' => $readiness->evaluate($event)]);
    }
}
