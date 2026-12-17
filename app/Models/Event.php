<?php

namespace App\Models;

use App\Casts\LocalDate;
use App\Casts\LocalTime;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\UserRole;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Evento administrable (XV años, boda, cumpleaños, etc.).
 *
 * Campos protegidos: `uuid`, `slug`, `owner_id`, `created_by`, `status`,
 * `published_at` y `archived_at` no son asignables masivamente. Los
 * identificadores se generan en el servidor y el estado solo cambia
 * con `transitionTo()`.
 *
 * Manejo de horarios: `event_date` + `event_time` son la fecha y hora
 * civiles locales en `timezone`. `startsAt()` las convierte al instante
 * UTC equivalente solo cuando ambas se conocen.
 *
 * @property int $id
 * @property string $uuid
 * @property string $slug
 * @property int $owner_id
 * @property int $created_by
 * @property EventType $type
 * @property string $name
 * @property string|null $celebrant_name
 * @property string|null $description
 * @property CarbonImmutable|null $event_date
 * @property string|null $event_time
 * @property string $timezone
 * @property EventStatus $status
 * @property int|null $capacity
 * @property CarbonImmutable|null $rsvp_deadline
 * @property Carbon|null $published_at
 * @property Carbon|null $archived_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable([
    'type',
    'name',
    'celebrant_name',
    'description',
    'event_date',
    'event_time',
    'timezone',
    'capacity',
    'rsvp_deadline',
])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, HasUuids;

    /**
     * Zona horaria predeterminada de la plataforma (mercado inicial).
     */
    public const DEFAULT_TIMEZONE = 'America/Mexico_City';

    /**
     * Longitud máxima de la parte legible del slug.
     */
    protected const SLUG_BASE_LENGTH = 80;

    public const COUNTDOWN_UNSCHEDULED = 'unscheduled';

    public const COUNTDOWN_DATE_ONLY = 'date_only';

    public const COUNTDOWN_SCHEDULED = 'scheduled';

    public const COUNTDOWN_PAST = 'past';

    /**
     * Valores por defecto del modelo, sincronizados con la migración.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'timezone' => self::DEFAULT_TIMEZONE,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'type' => EventType::class,
            'status' => EventStatus::class,
            'event_date' => LocalDate::class,
            'event_time' => LocalTime::class,
            'rsvp_deadline' => LocalDate::class,
            'owner_id' => 'integer',
            'created_by' => 'integer',
            'capacity' => 'integer',
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * Columnas que reciben un UUID generado en el servidor.
     *
     * El identificador interno sigue siendo el entero autoincremental.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * Las rutas identifican al evento por su UUID, nunca por el id interno.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasOne<EventSetting, $this>
     */
    public function settings(): HasOne
    {
        return $this->hasOne(EventSetting::class);
    }

    /**
     * @return HasMany<EventSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(EventSection::class);
    }

    /**
     * @return HasMany<EventLocation, $this>
     */
    public function locations(): HasMany
    {
        return $this->hasMany(EventLocation::class);
    }

    /**
     * @return HasMany<EventParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(EventParticipant::class);
    }

    /**
     * @return HasMany<EventScheduleItem, $this>
     */
    public function scheduleItems(): HasMany
    {
        return $this->hasMany(EventScheduleItem::class);
    }

    /**
     * @return HasMany<EventGiftOption, $this>
     */
    public function giftOptions(): HasMany
    {
        return $this->hasMany(EventGiftOption::class);
    }

    /**
     * Carga la configuración y los registros hijos en su orden manual.
     *
     * Una consulta por relación (sin N+1). El orden se aplica aquí y no
     * en la definición de la relación para no afectar consultas de
     * agregado (MAX, COUNT) bajo ONLY_FULL_GROUP_BY de MySQL.
     */
    public function loadConfiguration(): static
    {
        $ordered = fn ($query) => $query->orderBy('sort_order')->orderBy('id');

        return $this->load([
            'settings',
            'sections' => $ordered,
            'locations' => $ordered,
            'participants' => $ordered,
            'scheduleItems' => $ordered,
            'giftOptions' => $ordered,
        ]);
    }

    /**
     * Limita la consulta a los eventos que el usuario puede administrar.
     *
     * Superadministrador activo: todos. Organizador activo: solo los
     * propios. Cualquier otro caso: ninguno. Se aplica a listados,
     * búsquedas y conteos para no revelar eventos ajenos.
     *
     * @param  Builder<Event>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if (! $user->isActive()) {
            $query->whereRaw('1 = 0');

            return;
        }

        match ($user->role) {
            UserRole::SuperAdmin => null,
            UserRole::Organizer => $query->where('owner_id', $user->getKey()),
            default => $query->whereRaw('1 = 0'),
        };
    }

    /**
     * Instante UTC de inicio, o null si la fecha o la hora son desconocidas.
     *
     * La fecha y hora civiles se interpretan en la zona del evento y
     * después se convierten a UTC (respeta cambios de horario).
     */
    public function startsAt(): ?CarbonImmutable
    {
        if ($this->event_date === null || $this->event_time === null) {
            return null;
        }

        return CarbonImmutable::createFromFormat(
            'Y-m-d H:i',
            $this->event_date->format('Y-m-d').' '.$this->event_time,
            $this->timezone,
        )->utc();
    }

    /**
     * Datos para una cuenta regresiva, sin columnas adicionales.
     *
     * Estados:
     * - unscheduled: sin fecha configurada.
     * - date_only: fecha confirmada sin hora; `days_remaining` cuenta días
     *   civiles en la zona del evento y `starts_at_utc` es null.
     * - scheduled: fecha y hora confirmadas; `starts_at_utc` permite la
     *   cuenta regresiva completa.
     * - past: la fecha ya transcurrió (sin hora: a partir del día
     *   siguiente en la zona del evento; con hora: desde el inicio).
     *
     * @return array{state: string, event_date: string|null, event_time: string|null, timezone: string, starts_at_utc: string|null, local_today: string, days_remaining: int|null, is_past: bool}
     */
    public function countdown(?CarbonInterface $now = null): array
    {
        $now = CarbonImmutable::instance($now ?? now())->utc();
        $localToday = $now->setTimezone($this->timezone)->format('Y-m-d');
        $startsAt = $this->startsAt();

        $base = [
            'event_date' => $this->event_date?->format('Y-m-d'),
            'event_time' => $this->event_time,
            'timezone' => $this->timezone,
            'starts_at_utc' => $startsAt?->toIso8601ZuluString(),
            'local_today' => $localToday,
        ];

        if ($this->event_date === null) {
            return ['state' => self::COUNTDOWN_UNSCHEDULED, ...$base, 'days_remaining' => null, 'is_past' => false];
        }

        $isPast = $startsAt !== null
            ? $now->greaterThanOrEqualTo($startsAt)
            : $localToday > $base['event_date'];

        $daysRemaining = (int) CarbonImmutable::createFromFormat('!Y-m-d', $localToday, 'UTC')
            ->diffInDays($this->event_date, false);

        return [
            'state' => match (true) {
                $isPast => self::COUNTDOWN_PAST,
                $startsAt !== null => self::COUNTDOWN_SCHEDULED,
                default => self::COUNTDOWN_DATE_ONLY,
            },
            ...$base,
            'days_remaining' => $isPast ? null : max(0, $daysRemaining),
            'is_past' => $isPast,
        ];
    }

    /**
     * Determina si el contenido del evento puede editarse.
     */
    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    /**
     * Aplica una transición de estado permitida y habilitada.
     *
     * Único punto que modifica `status`, `published_at` y `archived_at`.
     * No guarda el modelo: el llamador decide cuándo persistir.
     *
     * @throws ValidationException
     */
    public function transitionTo(EventStatus $target): void
    {
        if (! $this->status->canTransitionTo($target) || ! $target->isEnabledTarget()) {
            throw ValidationException::withMessages([
                'status' => sprintf(
                    'No es posible cambiar el evento de "%s" a "%s".',
                    $this->status->label(),
                    $target->label(),
                ),
            ]);
        }

        $this->forceFill(match ($target) {
            EventStatus::Archived => ['status' => $target, 'archived_at' => now()],
            EventStatus::Draft => ['status' => $target, 'archived_at' => null, 'published_at' => null],
            default => ['status' => $target],
        });
    }

    /**
     * Genera un slug único y estable a partir del nombre.
     *
     * Se agrega un sufijo aleatorio para que el slug no sea predecible
     * ni choque con otros eventos del mismo nombre. Una vez asignado no
     * cambia aunque el nombre se edite. La restricción única de la base
     * de datos es la garantía final ante condiciones de carrera.
     */
    public static function generateUniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), self::SLUG_BASE_LENGTH, '');
        $base = rtrim($base, '-');

        if ($base === '') {
            $base = 'evento';
        }

        do {
            $slug = $base.'-'.Str::lower(Str::random(6));
        } while (static::query()->where('slug', $slug)->exists());

        return $slug;
    }
}
