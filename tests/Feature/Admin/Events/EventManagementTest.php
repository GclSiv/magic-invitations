<?php

use App\Enums\EventSectionKey;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\User;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->organizer = User::factory()->organizer()->create();
});

test('an organizer creates a draft with server generated identifiers and default configuration', function () {
    $response = $this->actingAs($this->organizer)
        ->postJson(route('admin.events.store'), [
            'type' => 'quinceanera',
            'name' => 'Fiesta de prueba',
            'celebrant_name' => 'Festejada Ficticia',
            'event_date' => '2030-05-18',
            'event_time' => '19:30',
            'timezone' => 'America/Mexico_City',
            'capacity' => 150,
            'rsvp_deadline' => '2030-05-01',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.status_label', 'Borrador')
        ->assertJsonPath('data.type_label', 'XV años')
        ->assertJsonPath('data.event_time', '19:30')
        ->assertJsonPath('data.is_owner', true)
        ->assertJsonPath('data.published_at', null)
        ->assertJsonPath('data.archived_at', null)
        ->assertJsonPath('data.permissions.publish', false)
        ->assertJsonMissingPath('data.id')
        ->assertJsonMissingPath('data.owner_id');

    $event = Event::sole();

    expect($event->owner_id)->toBe($this->organizer->id)
        ->and($event->created_by)->toBe($this->organizer->id)
        ->and($event->status)->toBe(EventStatus::Draft)
        ->and($event->uuid)->toBeUuid()
        ->and($event->slug)->toStartWith('fiesta-de-prueba-')
        ->and($event->settings)->not->toBeNull()
        ->and($event->sections()->count())->toBe(count(EventSectionKey::cases()));

    $response->assertJsonPath('data.uuid', $event->uuid)
        ->assertJsonPath('data.slug', $event->slug)
        ->assertJsonCount(count(EventSectionKey::cases()), 'data.sections');
});

test('a draft may be saved with only its type and name', function () {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.store'), ['type' => 'wedding', 'name' => 'Boda sin datos'])
        ->assertCreated()
        ->assertJsonPath('data.event_date', null)
        ->assertJsonPath('data.event_time', null)
        ->assertJsonPath('data.starts_at_utc', null)
        ->assertJsonPath('data.timezone', Event::DEFAULT_TIMEZONE);

    $event = Event::sole();

    // Una hora desconocida se conserva como desconocida, nunca 00:00.
    expect($event->getRawOriginal('event_time'))->toBeNull()
        ->and($event->startsAt())->toBeNull();
});

test('the local date and time are converted to a utc instant using the event time zone', function () {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.store'), [
            'type' => 'birthday',
            'name' => 'Cumpleaños',
            'event_date' => '2030-01-30',
            'event_time' => '20:00',
            'timezone' => 'America/Mexico_City',
        ])
        ->assertCreated()
        ->assertJsonPath('data.event_date', '2030-01-30')
        ->assertJsonPath('data.starts_at_utc', '2030-01-31T02:00:00Z');
});

test('creating a draft requires a type and a name', function () {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.store'), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'type' => 'El campo tipo es obligatorio.',
            'name' => 'El campo nombre es obligatorio.',
        ]);

    expect(Event::count())->toBe(0);
});

test('invalid event data is rejected', function (array $payload, string $field) {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.store'), ['type' => 'birthday', 'name' => 'Evento', ...$payload])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'unknown type' => [['type' => 'party'], 'type'],
    'name too long' => [['name' => str_repeat('a', 161)], 'name'],
    'invalid time zone' => [['timezone' => 'Mexico/Narnia'], 'timezone'],
    'time with seconds' => [['event_time' => '19:30:00'], 'event_time'],
    'impossible time' => [['event_time' => '25:00'], 'event_time'],
    'impossible date' => [['event_date' => '2030-02-30'], 'event_date'],
    'zero capacity' => [['capacity' => 0], 'capacity'],
    'negative capacity' => [['capacity' => -5], 'capacity'],
    'rsvp after the event' => [['event_date' => '2030-05-18', 'rsvp_deadline' => '2030-05-19'], 'rsvp_deadline'],
]);

test('each new event receives a unique uuid and slug even with the same name', function () {
    foreach (range(1, 3) as $attempt) {
        $this->actingAs($this->organizer)
            ->postJson(route('admin.events.store'), ['type' => 'birthday', 'name' => 'Mismo nombre'])
            ->assertCreated();
    }

    $events = Event::all();

    expect($events->pluck('uuid')->unique())->toHaveCount(3)
        ->and($events->pluck('slug')->unique())->toHaveCount(3);
});

test('client supplied identifiers are rejected on creation', function () {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.store'), [
            'type' => 'birthday',
            'name' => 'Evento',
            'uuid' => '0195f2b1-0000-7000-8000-000000000000',
            'slug' => 'slug-elegido',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['uuid', 'slug']);
});

test('a draft can be partially updated and keeps a stable slug', function () {
    $event = Event::factory()->ownedBy($this->organizer)->withDefaultConfiguration()->create([
        'name' => 'Nombre original',
        'capacity' => 80,
    ]);
    $originalSlug = $event->slug;

    $this->actingAs($this->organizer)
        ->patchJson(route('admin.events.update', $event), [
            'name' => 'Nombre corregido',
            'event_time' => '18:00',
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Nombre corregido')
        ->assertJsonPath('data.event_time', '18:00')
        ->assertJsonPath('data.capacity', 80)
        ->assertJsonPath('data.slug', $originalSlug);
});

test('an update cannot move the rsvp deadline after the stored event date', function () {
    $event = Event::factory()->ownedBy($this->organizer)->create(['event_date' => '2030-05-18']);

    $this->actingAs($this->organizer)
        ->patchJson(route('admin.events.update', $event), ['rsvp_deadline' => '2030-06-01'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('rsvp_deadline');

    $this->actingAs($this->organizer)
        ->patchJson(route('admin.events.update', $event), ['rsvp_deadline' => '2030-05-10'])
        ->assertOk()
        ->assertJsonPath('data.rsvp_deadline', '2030-05-10');
});

test('an event can be retrieved with its configuration', function () {
    $event = Event::factory()->ownedBy($this->organizer)->withDefaultConfiguration()->create();

    $this->actingAs($this->organizer)
        ->getJson(route('admin.events.show', $event))
        ->assertOk()
        ->assertJsonPath('data.uuid', $event->uuid)
        ->assertJsonStructure(['data' => [
            'settings', 'sections', 'locations', 'participants', 'schedule_items', 'gift_options', 'permissions',
        ]]);
});

test('events can be searched by event or celebrant name', function () {
    Event::factory()->ownedBy($this->organizer)->create(['name' => 'Gran fiesta verde']);
    Event::factory()->ownedBy($this->organizer)->create(['name' => 'Otro evento', 'celebrant_name' => 'Persona Verde']);
    Event::factory()->ownedBy($this->organizer)->create(['name' => 'Evento azul']);

    $this->actingAs($this->organizer)
        ->getJson(route('admin.events.index', ['search' => 'verde']))
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

test('search wildcards are treated as literal characters', function () {
    Event::factory()->ownedBy($this->organizer)->create(['name' => 'Descuento 100% fiesta']);
    Event::factory()->ownedBy($this->organizer)->create(['name' => 'Evento normal']);

    $this->actingAs($this->organizer)
        ->getJson(route('admin.events.index', ['search' => '%']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Descuento 100% fiesta');
});

test('events can be filtered by type and status', function () {
    Event::factory()->ownedBy($this->organizer)->create(['type' => EventType::Wedding]);
    Event::factory()->ownedBy($this->organizer)->create(['type' => EventType::Birthday]);
    Event::factory()->ownedBy($this->organizer)->archived()->create(['type' => EventType::Wedding]);

    $this->actingAs($this->organizer)
        ->getJson(route('admin.events.index', ['type' => 'wedding']))
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($this->organizer)
        ->getJson(route('admin.events.index', ['status' => 'archived']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.status', 'archived');

    $this->actingAs($this->organizer)
        ->getJson(route('admin.events.index', ['type' => 'kermesse', 'status' => 'deleted']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['type', 'status']);
});

test('events are sorted by date with unknown dates last', function () {
    Event::factory()->ownedBy($this->organizer)->create(['name' => 'Sin fecha']);
    Event::factory()->ownedBy($this->organizer)->create(['name' => 'Tardío', 'event_date' => '2031-01-01']);
    Event::factory()->ownedBy($this->organizer)->create(['name' => 'Temprano', 'event_date' => '2030-01-01']);

    $this->actingAs($this->organizer)
        ->getJson(route('admin.events.index'))
        ->assertOk()
        ->assertJsonPath('data.*.name', ['Temprano', 'Tardío', 'Sin fecha']);

    $this->actingAs($this->organizer)
        ->getJson(route('admin.events.index', ['sort' => '-event_date']))
        ->assertOk()
        ->assertJsonPath('data.*.name', ['Tardío', 'Temprano', 'Sin fecha']);

    $this->actingAs($this->organizer)
        ->getJson(route('admin.events.index', ['sort' => 'id; DROP TABLE events']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('sort');
});

test('the event listing is paginated', function () {
    Event::factory()->count(7)->ownedBy($this->organizer)->create();

    $this->actingAs($this->organizer)
        ->getJson(route('admin.events.index', ['per_page' => 5, 'page' => 2]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 7)
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.last_page', 2);

    $this->actingAs($this->organizer)
        ->getJson(route('admin.events.index', ['per_page' => 500]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
});

test('a draft can be archived and restored to draft', function () {
    $event = Event::factory()->ownedBy($this->organizer)->create();

    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.archive', $event))
        ->assertOk()
        ->assertJsonPath('data.status', 'archived')
        ->assertJsonPath('data.permissions.update', false)
        ->assertJsonPath('data.permissions.restore', true);

    expect($event->refresh()->archived_at)->not->toBeNull();

    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.restore', $event))
        ->assertOk()
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.archived_at', null);
});

test('invalid transitions are rejected', function () {
    $draft = Event::factory()->ownedBy($this->organizer)->create();
    $archived = Event::factory()->ownedBy($this->organizer)->archived()->create();

    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.restore', $draft))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');

    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.archive', $archived))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');
});

test('an archived event cannot be edited until it is restored', function () {
    $event = Event::factory()->ownedBy($this->organizer)->archived()->create();

    $this->actingAs($this->organizer)
        ->patchJson(route('admin.events.update', $event), ['name' => 'Cambio'])
        ->assertForbidden()
        ->assertJsonPath('message', 'Solo se pueden editar eventos en borrador.');
});

test('a request cannot publish an event', function () {
    $event = Event::factory()->ownedBy($this->organizer)->create();

    $this->actingAs($this->organizer)
        ->patchJson(route('admin.events.update', $event), [
            'status' => 'published',
            'published_at' => '2030-01-01 00:00:00',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['status', 'published_at']);

    $this->actingAs($this->organizer)
        ->postJson("/admin/eventos/{$event->uuid}/publicar")
        ->assertNotFound();

    expect($event->refresh()->status)->toBe(EventStatus::Draft)
        ->and($event->published_at)->toBeNull();
});

test('the lifecycle does not allow reaching disabled states in this phase', function (EventStatus $target) {
    $event = Event::factory()->ownedBy($this->organizer)->create();

    expect(fn () => $event->transitionTo($target))->toThrow(ValidationException::class);
    expect($event->status)->toBe(EventStatus::Draft);
})->with([
    'published' => [EventStatus::Published],
    'paused' => [EventStatus::Paused],
    'finished' => [EventStatus::Finished],
]);

test('status is not mass assignable', function () {
    $event = new Event;
    $event->fill(['status' => 'published', 'owner_id' => 99, 'uuid' => 'x', 'published_at' => now()]);

    expect($event->status)->toBe(EventStatus::Draft)
        ->and($event->owner_id)->toBeNull()
        ->and($event->getAttributes())->not->toHaveKeys(['uuid', 'published_at']);
});

test('events are never permanently deleted through the admin routes', function () {
    $event = Event::factory()->ownedBy($this->organizer)->create();

    $this->actingAs($this->organizer)
        ->deleteJson(route('admin.events.show', $event))
        ->assertMethodNotAllowed();

    expect(Event::count())->toBe(1);
});
