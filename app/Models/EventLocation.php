<?php

namespace App\Models;

use App\Casts\LocalDate;
use App\Casts\LocalTime;
use App\Enums\EventLocationType;
use Carbon\CarbonImmutable;
use Database\Factories\EventLocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Ubicación de un evento.
 *
 * `event_id` y `sort_order` no son asignables masivamente: se fijan
 * desde la relación del evento autorizado y desde las acciones.
 *
 * @property int $id
 * @property int $event_id
 * @property EventLocationType $type
 * @property string|null $name
 * @property string|null $address
 * @property string|null $address_references
 * @property string|null $latitude
 * @property string|null $longitude
 * @property string|null $google_maps_url
 * @property string|null $waze_url
 * @property CarbonImmutable|null $location_date
 * @property string|null $location_time
 * @property string|null $instructions
 * @property bool $is_enabled
 * @property int $sort_order
 */
#[Fillable([
    'type',
    'name',
    'address',
    'address_references',
    'latitude',
    'longitude',
    'google_maps_url',
    'waze_url',
    'location_date',
    'location_time',
    'instructions',
    'is_enabled',
])]
class EventLocation extends Model
{
    /** @use HasFactory<EventLocationFactory> */
    use HasFactory;

    /**
     * Valores por defecto del modelo, sincronizados con la migración.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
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
            'type' => EventLocationType::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'location_date' => LocalDate::class,
            'location_time' => LocalTime::class,
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Determina si la ubicación tiene una dirección capturada.
     */
    public function hasAddress(): bool
    {
        return filled($this->address);
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return HasMany<EventScheduleItem, $this>
     */
    public function scheduleItems(): HasMany
    {
        return $this->hasMany(EventScheduleItem::class);
    }
}
