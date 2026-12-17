<?php

namespace App\Models;

use App\Enums\EventSectionKey;
use Database\Factories\EventSectionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Visibilidad y orden de una sección de la invitación.
 *
 * Única fuente de verdad sobre qué se muestra. Ningún atributo es
 * asignable masivamente: las secciones solo se modifican desde
 * App\Actions\Events\SyncEventSections.
 *
 * @property int $id
 * @property int $event_id
 * @property EventSectionKey $section_key
 * @property bool $is_enabled
 * @property int $sort_order
 */
class EventSection extends Model
{
    /** @use HasFactory<EventSectionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'section_key' => EventSectionKey::class,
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
