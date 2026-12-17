<?php

namespace App\Models;

use App\Enums\EventGiftOptionType;
use Database\Factories\EventGiftOptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Opción de regalo de un evento.
 *
 * @property int $id
 * @property int $event_id
 * @property EventGiftOptionType $type
 * @property string $title
 * @property string|null $description
 * @property string|null $external_url
 * @property bool $is_enabled
 * @property int $sort_order
 */
#[Fillable(['type', 'title', 'description', 'external_url', 'is_enabled'])]
class EventGiftOption extends Model
{
    /** @use HasFactory<EventGiftOptionFactory> */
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
            'type' => EventGiftOptionType::class,
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
