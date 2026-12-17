<?php

namespace App\Http\Controllers\Admin\Events;

use App\Actions\Events\CreateEventDraft;
use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Events\IndexEventsRequest;
use App\Http\Requests\Admin\Events\StoreEventRequest;
use App\Http\Requests\Admin\Events\UpdateEventRequest;
use App\Http\Resources\EventResource;
use App\Http\Resources\EventSummaryResource;
use App\Models\Event;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Listado, creación, consulta y edición de eventos (JSON).
 */
class EventController extends Controller
{
    /**
     * Eventos visibles para el usuario, con búsqueda, filtros, orden y
     * paginación. `meta.counts` cuenta por estado con el mismo
     * aislamiento, la misma búsqueda y el mismo tipo (sin el filtro de
     * estado). Sin filtro de estado se excluyen los archivados.
     */
    public function index(IndexEventsRequest $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $search = $request->validated('search');
        $type = $request->validated('type');
        $status = $request->validated('status');
        [$sortColumn, $sortDirection] = IndexEventsRequest::SORTS[$request->validated('sort') ?? 'event_date'];

        $base = Event::query()
            ->visibleTo($user)
            ->when(filled($search), fn (Builder $query) => $this->applySearch($query, (string) $search))
            ->when(filled($type), fn (Builder $query) => $query->where('type', $type));

        $counts = $base->clone()
            ->toBase()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $events = $base->clone()
            ->when(
                filled($status),
                fn (Builder $query) => $query->where('status', $status),
                fn (Builder $query) => $query->where('status', '!=', EventStatus::Archived->value),
            )
            ->when($user->hasRole(UserRole::SuperAdmin), fn (Builder $query) => $query->with('owner:id,name'))
            ->when(
                $sortColumn === 'event_date',
                fn (Builder $query) => $query->orderByRaw('CASE WHEN event_date IS NULL THEN 1 ELSE 0 END'),
            )
            ->orderBy($sortColumn, $sortDirection)
            ->orderBy('id')
            ->paginate($request->integer('per_page', IndexEventsRequest::DEFAULT_PER_PAGE))
            ->withQueryString();

        return EventSummaryResource::collection($events)->additional([
            'meta' => [
                'counts' => collect(EventStatus::cases())
                    ->mapWithKeys(fn (EventStatus $case): array => [$case->value => (int) ($counts[$case->value] ?? 0)])
                    ->all(),
            ],
        ]);
    }

    /**
     * Crea un borrador propiedad del usuario autenticado.
     */
    public function store(StoreEventRequest $request, CreateEventDraft $createDraft): JsonResponse
    {
        $event = $createDraft->handle($request->user(), $request->validated());

        return EventResource::make($event->loadConfiguration())
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    /**
     * Detalle con configuración, secciones y registros hijos.
     */
    public function show(Event $event): EventResource
    {
        Gate::authorize('view', $event);

        return EventResource::make($event->loadConfiguration());
    }

    /**
     * Actualización parcial de un borrador.
     */
    public function update(UpdateEventRequest $request, Event $event): EventResource
    {
        $event->update($request->validated());

        return EventResource::make($event->loadConfiguration());
    }

    /**
     * Busca por nombre del evento o del festejado, escapando comodines.
     *
     * @param  Builder<Event>  $query
     */
    protected function applySearch(Builder $query, string $search): void
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        $query->where(fn (Builder $query) => $query
            ->whereRaw('name LIKE ? ESCAPE ?', [$pattern, '!'])
            ->orWhereRaw('celebrant_name LIKE ? ESCAPE ?', [$pattern, '!']));
    }
}
