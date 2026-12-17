<?php

namespace App\Services;

use App\Enums\EventLocationType;
use App\Enums\EventSectionKey;
use App\Models\Event;
use App\Models\EventLocation;
use App\Models\EventParticipant;
use App\Models\EventScheduleItem;
use App\Models\EventSection;

/**
 * Calcula el progreso de preparación de un evento.
 *
 * No guarda porcentajes: se recalcula siempre a partir de los datos.
 * No cambia el estado del evento: `ready_for_review` solo informa.
 *
 * Niveles de cada comprobación:
 * - draft: obligatorio para guardar un borrador (tipo, nombre, zona
 *   horaria). Siempre se cumple porque la validación lo exige; se
 *   informa en `draft_requirements` y no cuenta en el porcentaje.
 * - review: necesario para considerar el evento listo para revisión.
 *   Sus pendientes aparecen en `required_pending` y bloquean
 *   `ready_for_review`.
 * - publication: necesario solo para la futura publicación; aparece en
 *   `publication_pending` y no bloquea la revisión.
 * - optional: recomendado, nunca bloquea (`optional_pending`). La hora
 *   del evento es opcional: puede quedar sin confirmar.
 *
 * Reglas de cálculo:
 * - Las comprobaciones de una sección solo cuentan si la sección está
 *   habilitada; si está deshabilitada no penalizan ("disabled").
 * - Ubicaciones: `ceremony` exige una ceremonia (o civil) con dirección,
 *   `reception` una recepción con dirección y `locations` al menos una
 *   ubicación habilitada con dirección. Si las tres secciones están
 *   deshabilitadas no se exige ninguna ubicación.
 * - RSVP: la fecha límite solo se exige (nivel publication) si la
 *   sección `rsvp` está habilitada y `rsvp_enabled` es verdadero.
 * - Las secciones que dependen de módulos aún no desarrollados
 *   (fotografías, plantillas) se marcan "module_pending" y no cuentan.
 * - percentage = round(completed / total × 100) sobre las
 *   comprobaciones review, publication y optional que cuentan; si
 *   total es 0 el porcentaje es 0.
 * - ready_for_review = total > 0 y sin pendientes de nivel review.
 *
 * Este progreso es distinto del futuro porcentaje de confirmaciones.
 */
class EventReadinessService
{
    public const LEVEL_DRAFT = 'draft';

    public const LEVEL_REVIEW = 'review';

    public const LEVEL_PUBLICATION = 'publication';

    public const LEVEL_OPTIONAL = 'optional';

    public const STATUS_COMPLETE = 'complete';

    public const STATUS_PENDING = 'pending';

    public const STATUS_DISABLED = 'disabled';

    public const SECTION_COMPLETE = 'complete';

    public const SECTION_INCOMPLETE = 'incomplete';

    public const SECTION_DISABLED = 'disabled';

    public const SECTION_MODULE_PENDING = 'module_pending';

    /**
     * Módulos futuros de los que dependen algunas secciones.
     *
     * @var array<string, string>
     */
    public const PENDING_MODULES = [
        'media' => 'Fotografías y multimedia (MEDIA-01)',
        'templates' => 'Plantillas y diseño de la invitación',
        'guests' => 'Invitados y confirmaciones',
        'publication' => 'Publicación y enlaces de acceso',
    ];

    /**
     * Secciones cuyo contenido depende de un módulo no desarrollado.
     *
     * @var array<string, string>
     */
    protected const SECTION_MODULES = [
        'envelope' => 'templates',
        'cover' => 'media',
    ];

    /**
     * Comprobaciones generales que una sección reutiliza sin contarlas
     * de nuevo.
     *
     * @var array<string, list<string>>
     */
    protected const SECTION_REFERENCES = [
        'countdown' => ['general.event_date'],
    ];

    /**
     * @return array{
     *     percentage: int,
     *     completed: int,
     *     total: int,
     *     draft_requirements: list<array{key: string, label: string, status: string}>,
     *     required_pending: list<array{key: string, label: string, section: string|null, level: string}>,
     *     publication_pending: list<array{key: string, label: string, section: string|null, level: string}>,
     *     optional_pending: list<array{key: string, label: string, section: string|null, level: string}>,
     *     sections: list<array{key: string, label: string, is_enabled: bool, status: string, pending: list<string>, module: string|null}>,
     *     modules_pending: list<array{key: string, label: string}>,
     *     ready_for_review: bool
     * }
     */
    public function evaluate(Event $event): array
    {
        $event->loadMissing(['settings', 'sections', 'locations', 'participants', 'scheduleItems', 'giftOptions']);

        $enabledSections = $this->enabledSections($event);
        $items = $this->items($event, $enabledSections);

        $counted = array_filter($items, fn (array $item): bool => $item['level'] !== self::LEVEL_DRAFT
            && $item['status'] !== self::STATUS_DISABLED);
        $completed = count(array_filter($counted, fn (array $item): bool => $item['status'] === self::STATUS_COMPLETE));
        $total = count($counted);

        $requiredPending = $this->pendingOf($counted, self::LEVEL_REVIEW);

        return [
            'percentage' => $total === 0 ? 0 : (int) round($completed / $total * 100),
            'completed' => $completed,
            'total' => $total,
            'draft_requirements' => array_values(array_map(
                fn (array $item): array => ['key' => $item['key'], 'label' => $item['label'], 'status' => $item['status']],
                array_filter($items, fn (array $item): bool => $item['level'] === self::LEVEL_DRAFT),
            )),
            'required_pending' => $requiredPending,
            'publication_pending' => $this->pendingOf($counted, self::LEVEL_PUBLICATION),
            'optional_pending' => $this->pendingOf($counted, self::LEVEL_OPTIONAL),
            'sections' => $this->sections($enabledSections, $items),
            'modules_pending' => array_map(
                fn (string $key, string $label): array => ['key' => $key, 'label' => $label],
                array_keys(self::PENDING_MODULES),
                self::PENDING_MODULES,
            ),
            'ready_for_review' => $total > 0 && $requiredPending === [],
        ];
    }

    /**
     * Visibilidad efectiva por sección (una sección sin registro se
     * considera habilitada, igual que la configuración predeterminada).
     *
     * @return array<string, bool>
     */
    protected function enabledSections(Event $event): array
    {
        $stored = $event->sections->mapWithKeys(
            fn (EventSection $section): array => [$section->section_key->value => $section->is_enabled],
        );

        $enabled = [];

        foreach (EventSectionKey::cases() as $key) {
            $enabled[$key->value] = (bool) $stored->get($key->value, true);
        }

        return $enabled;
    }

    /**
     * @param  array<string, bool>  $enabledSections
     * @return array<string, array{key: string, label: string, section: string|null, level: string, status: string}>
     */
    protected function items(Event $event, array $enabledSections): array
    {
        $settings = $event->settings;
        $enabledLocations = $event->locations->filter(fn (EventLocation $location): bool => $location->is_enabled);
        $locatedOfType = fn (EventLocationType ...$types): bool => $enabledLocations->contains(
            fn (EventLocation $location): bool => in_array($location->type, $types, true) && $location->hasAddress(),
        );
        $enabledSchedule = $event->scheduleItems->filter(fn (EventScheduleItem $item): bool => $item->is_enabled);

        $definitions = [
            // Obligatorio para guardar: informativo, no cuenta en el porcentaje.
            ['general.type', 'Tipo de celebración', null, self::LEVEL_DRAFT, true],
            ['general.name', 'Nombre del evento', null, self::LEVEL_DRAFT, filled($event->name)],
            ['general.timezone', 'Zona horaria', null, self::LEVEL_DRAFT, filled($event->timezone)],

            // Información general: siempre cuenta.
            ['general.celebrant_name', 'Nombre de presentación del festejado', null, self::LEVEL_REVIEW, filled($event->celebrant_name)],
            ['general.event_date', 'Fecha del evento', null, self::LEVEL_REVIEW, $event->event_date !== null],
            ['general.event_time', 'Hora del evento (puede quedar sin confirmar)', null, self::LEVEL_OPTIONAL, $event->event_time !== null],
            ['general.description', 'Descripción del evento', null, self::LEVEL_OPTIONAL, filled($event->description)],
            ['general.capacity', 'Capacidad del evento', null, self::LEVEL_OPTIONAL, $event->capacity !== null],
            ['settings.welcome_message', 'Mensaje de bienvenida', null, self::LEVEL_OPTIONAL, filled($settings?->welcome_message)],

            // Contenido de secciones: solo cuenta si la sección está habilitada.
            ['presentation.message', 'Mensaje de presentación', 'presentation', self::LEVEL_REVIEW, filled($settings?->presentation_message)],
            ['family.participants', 'Al menos un participante visible', 'family', self::LEVEL_REVIEW, $event->participants->contains(fn (EventParticipant $participant): bool => $participant->is_visible)],
            ['ceremony.location', 'Ubicación de ceremonia con dirección', 'ceremony', self::LEVEL_REVIEW, $locatedOfType(EventLocationType::Ceremony, EventLocationType::Civil)],
            ['reception.location', 'Ubicación de recepción con dirección', 'reception', self::LEVEL_REVIEW, $locatedOfType(EventLocationType::Reception)],
            ['locations.primary', 'Al menos una ubicación habilitada con dirección', 'locations', self::LEVEL_REVIEW, $enabledLocations->contains(fn (EventLocation $location): bool => $location->hasAddress())],
            ['locations.navigation', 'Enlace de navegación o coordenadas en cada ubicación habilitada', 'locations', self::LEVEL_OPTIONAL, $enabledLocations->isNotEmpty() && $enabledLocations->every(
                fn (EventLocation $location): bool => filled($location->google_maps_url) || filled($location->waze_url) || $location->latitude !== null,
            )],
            ['schedule.items', 'Al menos una actividad habilitada en el itinerario', 'schedule', self::LEVEL_REVIEW, $enabledSchedule->isNotEmpty()],
            ['schedule.times', 'Hora de inicio en cada actividad habilitada', 'schedule', self::LEVEL_OPTIONAL, $enabledSchedule->isNotEmpty() && $enabledSchedule->every(
                fn (EventScheduleItem $item): bool => $item->start_time !== null,
            )],
            ['dress_code.description', 'Título o descripción del código de vestimenta', 'dress_code', self::LEVEL_REVIEW, filled($settings?->dress_code_title) || filled($settings?->dress_code_description)],
            ['gifts.options', 'Al menos una opción de regalo habilitada', 'gifts', self::LEVEL_REVIEW, $event->giftOptions->contains(fn ($option): bool => $option->is_enabled)],
            ['rsvp.deadline', 'Fecha límite de confirmación', 'rsvp', self::LEVEL_PUBLICATION, $event->rsvp_deadline !== null],
            ['rsvp.message', 'Mensaje de confirmación', 'rsvp', self::LEVEL_OPTIONAL, filled($settings?->rsvp_message)],
            ['farewell.message', 'Mensaje de despedida', 'farewell', self::LEVEL_REVIEW, filled($settings?->farewell_message)],
        ];

        // Comprobaciones que no aplican aunque su sección esté habilitada.
        $notApplicable = [
            // Sin confirmaciones habilitadas no se necesita fecha límite.
            'rsvp.deadline' => $settings !== null && ! $settings->rsvp_enabled,
        ];

        $items = [];

        foreach ($definitions as [$key, $label, $section, $level, $isComplete]) {
            $status = match (true) {
                $section !== null && ! $enabledSections[$section] => self::STATUS_DISABLED,
                $notApplicable[$key] ?? false => self::STATUS_DISABLED,
                $isComplete => self::STATUS_COMPLETE,
                default => self::STATUS_PENDING,
            };

            $items[$key] = [
                'key' => $key,
                'label' => $label,
                'section' => $section,
                'level' => $level,
                'status' => $status,
            ];
        }

        return $items;
    }

    /**
     * @param  array<string, bool>  $enabledSections
     * @param  array<string, array{key: string, label: string, section: string|null, level: string, status: string}>  $items
     * @return list<array{key: string, label: string, is_enabled: bool, status: string, pending: list<string>, module: string|null}>
     */
    protected function sections(array $enabledSections, array $items): array
    {
        $sections = [];

        foreach (EventSectionKey::cases() as $key) {
            $isEnabled = $enabledSections[$key->value];
            $module = self::SECTION_MODULES[$key->value] ?? null;

            $related = array_filter($items, fn (array $item): bool => $item['section'] === $key->value
                || in_array($item['key'], self::SECTION_REFERENCES[$key->value] ?? [], true));

            $pending = array_values(array_map(
                fn (array $item): string => $item['key'],
                array_filter($related, fn (array $item): bool => $item['status'] === self::STATUS_PENDING),
            ));

            $sections[] = [
                'key' => $key->value,
                'label' => $key->label(),
                'is_enabled' => $isEnabled,
                'status' => match (true) {
                    ! $isEnabled => self::SECTION_DISABLED,
                    $module !== null => self::SECTION_MODULE_PENDING,
                    $pending !== [] => self::SECTION_INCOMPLETE,
                    default => self::SECTION_COMPLETE,
                },
                'pending' => $isEnabled ? $pending : [],
                'module' => $module,
            ];
        }

        return $sections;
    }

    /**
     * @param  array<string, array{key: string, label: string, section: string|null, level: string, status: string}>  $items
     * @return list<array{key: string, label: string, section: string|null, level: string}>
     */
    protected function pendingOf(array $items, string $level): array
    {
        return array_values(array_map(
            fn (array $item): array => ['key' => $item['key'], 'label' => $item['label'], 'section' => $item['section'], 'level' => $item['level']],
            array_filter($items, fn (array $item): bool => $item['level'] === $level && $item['status'] === self::STATUS_PENDING),
        ));
    }
}
