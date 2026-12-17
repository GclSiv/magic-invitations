<?php

namespace App\Http\Controllers\Admin\Events;

use App\Enums\EventGiftOptionType;
use App\Enums\EventLocationType;
use App\Enums\EventParticipantRole;
use App\Enums\EventSectionKey;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\ScheduleIconKey;
use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Catálogos de valores permitidos con sus etiquetas en español.
 *
 * Fuente única para los formularios de ADMIN-01: evita duplicar las
 * enumeraciones en el frontend.
 */
class EventCatalogController extends Controller
{
    public function __invoke(): JsonResponse
    {
        Gate::authorize('viewAny', Event::class);

        $options = fn (array $cases): array => array_map(
            fn ($case): array => ['value' => $case->value, 'label' => $case->label()],
            $cases,
        );

        return response()->json(['data' => [
            'event_types' => $options(EventType::cases()),
            'event_statuses' => $options(EventStatus::cases()),
            'location_types' => $options(EventLocationType::cases()),
            'participant_roles' => $options(EventParticipantRole::cases()),
            'gift_option_types' => $options(EventGiftOptionType::cases()),
            'section_keys' => $options(EventSectionKey::cases()),
            'schedule_icon_keys' => $options(ScheduleIconKey::cases()),
            'default_timezone' => Event::DEFAULT_TIMEZONE,
        ]]);
    }
}
