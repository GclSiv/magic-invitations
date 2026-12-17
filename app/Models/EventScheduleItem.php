<?php

namespace App\Models;

use App\Casts\LocalDate;
use App\Casts\LocalTime;
use App\Enums\ScheduleIconKey;
use Carbon\CarbonImmutable;
use Database\Factories\EventScheduleItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Actividad del itinerario.
 *
 * Fecha y horas civiles locales del evento. `ends_next_day` indica que
 * `end_time` corresponde al día siguiente de `scheduled_date`.
 *
 * @property int $id
 * @property int $event_id
 * @property int|null $event_location_id
 * @property string $title
 * @property string|null $description
 * @property CarbonImmutable|null $scheduled_date
 * @property string|null $start_time
 * @property string|null $end_time
 * @property bool $ends_next_day
 * @property ScheduleIconKey|null $icon_key
 * @property int $sort_order
 * @property bool $is_enabled
 */
#[Fillable([
    'event_location_id',
    'title',
    'description',
    'scheduled_date',
    'start_time',
    'end_time',
    'ends_next_day',
    'icon_key',
    'is_enabled',
])]
class EventScheduleItem extends Model
{
    /** @use HasFactory<EventScheduleItemFactory> */
    use HasFactory;

    /**
     * Valores por defecto del modelo, sincronizados con la migración.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'ends_next_day' => false,
        'is_enabled' => true,
        'sort_order' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'scheduled_date' => LocalDate::class,
            'start_time' => LocalTime::class,
            'end_time' => LocalTime::class,
            'ends_next_day' => 'boolean',
            'icon_key' => ScheduleIconKey::class,
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Fecha civil en la que termina la actividad, si se conoce.
     */
    public function endDate(): ?CarbonImmutable
    {
        if ($this->scheduled_date === null || $this->end_time === null) {
            return null;
        }

        return $this->ends_next_day ? $this->scheduled_date->addDay() : $this->scheduled_date;
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<EventLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(EventLocation::class, 'event_location_id');
    }
}
