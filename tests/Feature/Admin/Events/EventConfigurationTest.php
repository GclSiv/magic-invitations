<?php

use App\Enums\EventSectionKey;
use App\Models\Event;
use App\Models\EventSection;
use App\Models\EventSetting;
use App\Models\User;
use Illuminate\Database\QueryException;

beforeEach(function () {
    $this->organizer = User::factory()->organizer()->create();
    $this->event = Event::factory()->ownedBy($this->organizer)->withDefaultConfiguration()->create();
});

/**
 * Secciones en el orden predeterminado con los cambios indicados.
 *
 * @param  array<string, bool>  $overrides
 * @return list<array{key: string, is_enabled: bool}>
 */
function eventSectionsPayload(array $overrides = []): array
{
    return array_map(
        fn (EventSectionKey $key): array => ['key' => $key->value, 'is_enabled' => $overrides[$key->value] ?? true],
        EventSectionKey::cases(),
    );
}

test('a new draft gets default settings without predefined texts', function () {
    $this->actingAs($this->organizer)
        ->getJson(route('admin.events.show', $this->event))
        ->assertOk()
        ->assertJsonPath('data.settings.rsvp_enabled', true)
        ->assertJsonPath('data.settings.allow_guest_messages', false)
        ->assertJsonPath('data.settings.allow_song_requests', false)
        ->assertJsonPath('data.settings.show_calendar', true)
        ->assertJsonPath('data.settings.dress_code_description', null)
        ->assertJsonPath('data.settings.welcome_message', null)
        ->assertJsonPath('data.sections.*.key', array_map(fn (EventSectionKey $key) => $key->value, EventSectionKey::cases()));
});

test('an event has exactly one settings record', function () {
    expect(fn () => EventSetting::factory()->create(['event_id' => $this->event->id]))
        ->toThrow(QueryException::class);
});

test('settings can be updated partially and texts are stored as plain text', function () {
    $this->actingAs($this->organizer)
        ->patchJson(route('admin.events.settings.update', $this->event), [
            'dress_code_title' => 'Código de vestimenta',
            'dress_code_description' => '¡Ven como quieras! <b>sin etiquetas</b>',
            'allow_song_requests' => true,
        ])
        ->assertOk()
        ->assertJsonPath('data.dress_code_title', 'Código de vestimenta')
        ->assertJsonPath('data.dress_code_description', '¡Ven como quieras! <b>sin etiquetas</b>')
        ->assertJsonPath('data.allow_song_requests', true)
        ->assertJsonPath('data.rsvp_enabled', true);

    $this->actingAs($this->organizer)
        ->patchJson(route('admin.events.settings.update', $this->event), ['welcome_message' => 'Bienvenidos'])
        ->assertOk()
        ->assertJsonPath('data.dress_code_title', 'Código de vestimenta')
        ->assertJsonPath('data.welcome_message', 'Bienvenidos');

    expect(EventSetting::where('event_id', $this->event->id)->count())->toBe(1);
});

test('settings reject oversized texts and non boolean options', function () {
    $this->actingAs($this->organizer)
        ->patchJson(route('admin.events.settings.update', $this->event), [
            'farewell_message' => str_repeat('a', 2001),
            'rsvp_enabled' => 'quizás',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['farewell_message', 'rsvp_enabled']);
});

test('sections can be disabled and reordered', function () {
    $payload = array_reverse(eventSectionsPayload(['gifts' => false, 'countdown' => false]));

    $this->actingAs($this->organizer)
        ->putJson(route('admin.events.sections.update', $this->event), ['sections' => $payload])
        ->assertOk()
        ->assertJsonPath('data.0.key', 'farewell')
        ->assertJsonPath('data.12.key', 'envelope');

    $gifts = EventSection::where('event_id', $this->event->id)->where('section_key', 'gifts')->sole();

    expect($gifts->is_enabled)->toBeFalse()
        ->and(EventSection::where('event_id', $this->event->id)->count())->toBe(count(EventSectionKey::cases()));
});

test('section updates reject duplicated, unknown or missing keys', function (Closure $mutate, string $error) {
    $payload = $mutate(eventSectionsPayload());

    $this->actingAs($this->organizer)
        ->putJson(route('admin.events.sections.update', $this->event), ['sections' => $payload])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);
})->with([
    'duplicated key' => [fn (array $sections) => [...array_slice($sections, 0, -1), $sections[0]], 'sections.12.key'],
    'unknown key' => [fn (array $sections) => [...array_slice($sections, 0, -1), ['key' => 'private_letter', 'is_enabled' => true]], 'sections.12.key'],
    'missing key' => [fn (array $sections) => array_slice($sections, 0, -1), 'sections'],
    'extra attribute' => [fn (array $sections) => [...array_slice($sections, 0, -1), ['key' => 'farewell', 'is_enabled' => true, 'event_id' => 99]], 'sections.12'],
]);

test('the default section configuration can be restored', function () {
    $this->actingAs($this->organizer)
        ->putJson(route('admin.events.sections.update', $this->event), [
            'sections' => array_reverse(eventSectionsPayload(['rsvp' => false])),
        ])
        ->assertOk();

    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.sections.reset', $this->event))
        ->assertOk()
        ->assertJsonPath('data.0.key', 'envelope')
        ->assertJsonPath('data.*.is_enabled', array_fill(0, count(EventSectionKey::cases()), true));
});

test('the section key is unique per event at the database level', function () {
    expect(fn () => EventSection::factory()->create([
        'event_id' => $this->event->id,
        'section_key' => EventSectionKey::Cover,
    ]))->toThrow(QueryException::class);
});
