<?php

namespace App\Models;

use Database\Factories\EventSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Textos generales y opciones funcionales de un evento (uno a uno).
 *
 * No controla la visibilidad de secciones (ver EventSection). Los
 * textos se guardan como texto plano: nunca se interpretan como HTML.
 *
 * @property int $id
 * @property int $event_id
 * @property string|null $welcome_message
 * @property string|null $presentation_message
 * @property string|null $farewell_message
 * @property string|null $dress_code_title
 * @property string|null $dress_code_description
 * @property string|null $dress_code_notes
 * @property string|null $gift_message
 * @property string|null $rsvp_message
 * @property bool $rsvp_enabled
 * @property bool $allow_guest_messages
 * @property bool $allow_song_requests
 * @property bool $show_calendar
 */
#[Fillable([
    'welcome_message',
    'presentation_message',
    'farewell_message',
    'dress_code_title',
    'dress_code_description',
    'dress_code_notes',
    'gift_message',
    'rsvp_message',
    'rsvp_enabled',
    'allow_guest_messages',
    'allow_song_requests',
    'show_calendar',
])]
class EventSetting extends Model
{
    /** @use HasFactory<EventSettingFactory> */
    use HasFactory;

    /**
     * Textos personalizados (excluidos por defecto al duplicar).
     */
    public const MESSAGE_FIELDS = [
        'welcome_message',
        'presentation_message',
        'farewell_message',
        'dress_code_title',
        'dress_code_description',
        'dress_code_notes',
        'gift_message',
        'rsvp_message',
    ];

    /**
     * Opciones funcionales (siempre se copian al duplicar configuración).
     */
    public const OPTION_FIELDS = [
        'rsvp_enabled',
        'allow_guest_messages',
        'allow_song_requests',
        'show_calendar',
    ];

    /**
     * Valores por defecto del modelo, sincronizados con la migración.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'rsvp_enabled' => true,
        'allow_guest_messages' => false,
        'allow_song_requests' => false,
        'show_calendar' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rsvp_enabled' => 'boolean',
            'allow_guest_messages' => 'boolean',
            'allow_song_requests' => 'boolean',
            'show_calendar' => 'boolean',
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
