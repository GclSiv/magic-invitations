<?php

namespace App\Models;

use App\Enums\EventParticipantRole;
use Database\Factories\EventParticipantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Persona mencionada en un evento (familia, padrinos, anfitriones).
 *
 * `celebrant_name` del evento es el nombre principal; los participantes
 * con papel "celebrant" representan festejados adicionales (gemelos,
 * pareja) y no pueden repetir el nombre principal.
 *
 * @property int $id
 * @property int $event_id
 * @property EventParticipantRole $role
 * @property string $name
 * @property string|null $custom_label
 * @property int $sort_order
 * @property bool $is_visible
 */
#[Fillable(['role', 'name', 'custom_label', 'is_visible'])]
class EventParticipant extends Model
{
    /** @use HasFactory<EventParticipantFactory> */
    use HasFactory;

    /**
     * Valores por defecto del modelo, sincronizados con la migración.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_visible' => true,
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
            'role' => EventParticipantRole::class,
            'is_visible' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Etiqueta visible: la personalizada o la del papel.
     */
    public function displayLabel(): string
    {
        return filled($this->custom_label) ? $this->custom_label : $this->role->label();
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
