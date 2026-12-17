<?php

use App\Enums\EventSectionKey;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventGiftOption;
use App\Models\EventLocation;
use App\Models\EventParticipant;
use App\Models\EventScheduleItem;
use App\Models\EventSection;
use App\Models\User;

beforeEach(function () {
    $this->organizer = User::factory()->organizer()->create();
    $this->source = Event::factory()
        ->ownedBy($this->organizer)
        ->withGeneralInformation()
        ->withDefaultConfiguration()
        ->archived()
        ->create(['name' => 'Evento original', 'description' => 'Descripción personal', 'capacity' => 120]);

    $this->source->settings->update([
        'welcome_message' => 'Mensaje personal',
        'dress_code_title' => 'Vestimenta temática',
        'allow_song_requests' => true,
    ]);
    EventSection::where('event_id', $this->source->id)->where('section_key', 'gifts')->update(['is_enabled' => false]);

    $this->reception = EventLocation::factory()->for($this->source)->create([
        'address' => 'Calle Privada 742',
        'address_references' => 'Casa azul junto a la tienda',
        'latitude' => 19.4326077,
        'longitude' => -99.133208,
        'google_maps_url' => 'https://maps.app.goo.gl/privado',
        'waze_url' => 'https://waze.com/ul?ll=19.43,-99.13',
        'instructions' => 'Tocar el timbre dos veces',
        'location_date' => '2030-05-18',
        'location_time' => '20:00',
    ]);
    EventScheduleItem::factory()->for($this->source)->create([
        'title' => 'Cena',
        'event_location_id' => $this->reception->id,
        'scheduled_date' => '2030-05-18',
    ]);
    EventGiftOption::factory()->for($this->source)->create(['external_url' => 'https://tienda.example.com/mesa/privada']);
    EventParticipant::factory()->for($this->source)->create(['name' => 'Madrina Ficticia']);
});

test('a duplicate is an independent draft owned by whoever duplicates it', function () {
    $response = $this->actingAs($this->organizer)
        ->postJson(route('admin.events.duplicate', $this->source))
        ->assertCreated()
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.published_at', null)
        ->assertJsonPath('data.archived_at', null);

    $copy = Event::where('uuid', $response->json('data.uuid'))->sole();

    expect($copy->id)->not->toBe($this->source->id)
        ->and($copy->uuid)->not->toBe($this->source->uuid)
        ->and($copy->slug)->not->toBe($this->source->slug)
        ->and($copy->status)->toBe(EventStatus::Draft)
        ->and($copy->owner_id)->toBe($this->organizer->id)
        ->and($copy->created_by)->toBe($this->organizer->id);

    // El origen no cambia.
    expect($this->source->refresh()->status)->toBe(EventStatus::Archived)
        ->and($this->source->locations()->count())->toBe(1);
});

test('a super admin who duplicates becomes the owner of the copy', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $response = $this->actingAs($superAdmin)
        ->postJson(route('admin.events.duplicate', $this->source), ['name' => 'Plantilla'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Plantilla');

    expect(Event::where('uuid', $response->json('data.uuid'))->sole()->owner_id)->toBe($superAdmin->id);
});

test('a default duplicate gets a generic name without the original personal name', function () {
    $response = $this->actingAs($this->organizer)
        ->postJson(route('admin.events.duplicate', $this->source))
        ->assertCreated()
        ->assertJsonPath('data.name', 'Borrador duplicado (Cumpleaños)');

    expect($response->json('data.name'))->not->toContain('Evento original')
        ->and($response->json('data.slug'))->not->toContain('evento-original');
});

test('a default duplicate keeps only type, time zone, generic options and sections', function () {
    $response = $this->actingAs($this->organizer)
        ->postJson(route('admin.events.duplicate', $this->source))
        ->assertCreated()
        ->assertJsonPath('data.type', $this->source->type->value)
        ->assertJsonPath('data.timezone', $this->source->timezone)
        ->assertJsonPath('data.settings.allow_song_requests', true);

    $gifts = collect($response->json('data.sections'))->firstWhere('key', 'gifts');
    expect($gifts['is_enabled'])->toBeFalse()
        ->and($response->json('data.sections.*.key'))->toBe(array_map(fn (EventSectionKey $key) => $key->value, EventSectionKey::cases()));
});

test('a default duplicate copies no personal or event specific data', function () {
    $response = $this->actingAs($this->organizer)
        ->postJson(route('admin.events.duplicate', $this->source))
        ->assertCreated()
        ->assertJsonPath('data.celebrant_name', null)
        ->assertJsonPath('data.description', null)
        ->assertJsonPath('data.event_date', null)
        ->assertJsonPath('data.event_time', null)
        ->assertJsonPath('data.starts_at_utc', null)
        ->assertJsonPath('data.rsvp_deadline', null)
        ->assertJsonPath('data.capacity', null)
        ->assertJsonPath('data.settings.welcome_message', null)
        ->assertJsonPath('data.settings.dress_code_title', null)
        ->assertJsonCount(0, 'data.participants')
        ->assertJsonCount(0, 'data.locations')
        ->assertJsonCount(0, 'data.schedule_items')
        ->assertJsonCount(0, 'data.gift_options');

    $copy = Event::where('uuid', $response->json('data.uuid'))->sole();
    $serialized = json_encode($response->json('data'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    foreach (['Festejada Ficticia', 'Madrina Ficticia', 'Calle Privada 742', 'Casa azul', 'maps.app.goo.gl', 'waze.com', 'Tocar el timbre', 'Descripción personal', 'tienda.example.com', 'Mensaje personal', 'Vestimenta temática', '2030-05'] as $privateValue) {
        expect($serialized)->not->toContain($privateValue);
    }

    expect(EventLocation::where('event_id', $copy->id)->exists())->toBeFalse()
        ->and(EventGiftOption::where('event_id', $copy->id)->exists())->toBeFalse()
        ->and(EventParticipant::where('event_id', $copy->id)->exists())->toBeFalse()
        ->and(EventScheduleItem::where('event_id', $copy->id)->exists())->toBeFalse();
});

test('locations, schedule and gifts are copied only when explicitly selected', function () {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.duplicate', $this->source), [
            'include_locations' => true,
            'include_schedule' => true,
            'include_gifts' => true,
        ])
        ->assertCreated()
        ->assertJsonPath('data.locations.0.address', 'Calle Privada 742')
        ->assertJsonPath('data.locations.0.google_maps_url', 'https://maps.app.goo.gl/privado')
        ->assertJsonPath('data.locations.0.location_date', null)
        ->assertJsonPath('data.locations.0.location_time', '20:00')
        ->assertJsonPath('data.schedule_items.0.title', 'Cena')
        ->assertJsonPath('data.schedule_items.0.scheduled_date', null)
        ->assertJsonPath('data.gift_options.0.external_url', 'https://tienda.example.com/mesa/privada')
        // Fecha, hora y capacidad del evento nunca se copian.
        ->assertJsonPath('data.event_date', null)
        ->assertJsonPath('data.event_time', null)
        ->assertJsonPath('data.capacity', null);
});

test('messages and participants are copied only when requested', function () {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.duplicate', $this->source), [
            'include_messages' => true,
            'include_participants' => true,
        ])
        ->assertCreated()
        ->assertJsonPath('data.description', 'Descripción personal')
        ->assertJsonPath('data.celebrant_name', 'Festejada Ficticia')
        ->assertJsonPath('data.settings.welcome_message', 'Mensaje personal')
        ->assertJsonPath('data.participants.0.name', 'Madrina Ficticia');
});

test('sections and generic settings may be excluded too', function () {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.duplicate', $this->source), [
            'include_sections' => false,
            'include_settings' => false,
        ])
        ->assertCreated()
        ->assertJsonPath('data.settings.allow_song_requests', false)
        ->assertJsonCount(count(EventSectionKey::cases()), 'data.sections')
        ->assertJsonPath('data.sections.*.is_enabled', array_fill(0, count(EventSectionKey::cases()), true));
});

test('a schedule copied without its locations keeps no location reference', function () {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.duplicate', $this->source), ['include_schedule' => true])
        ->assertCreated()
        ->assertJsonCount(0, 'data.locations')
        ->assertJsonCount(1, 'data.schedule_items')
        ->assertJsonPath('data.schedule_items.0.event_location_id', null);
});

test('copied relations belong to the copy and never point to the original', function () {
    $response = $this->actingAs($this->organizer)
        ->postJson(route('admin.events.duplicate', $this->source), [
            'include_locations' => true,
            'include_schedule' => true,
            'include_gifts' => true,
            'include_participants' => true,
        ])
        ->assertCreated();

    $copy = Event::where('uuid', $response->json('data.uuid'))->sole();
    $copiedLocation = $copy->locations()->sole();
    $copiedItem = $copy->scheduleItems()->sole();

    expect($copiedLocation->id)->not->toBe($this->reception->id)
        ->and($copiedItem->event_location_id)->toBe($copiedLocation->id)
        ->and($copy->giftOptions()->count())->toBe(1)
        ->and($copy->participants()->count())->toBe(1)
        ->and($copy->settings()->count())->toBe(1)
        ->and(EventScheduleItem::where('event_location_id', $this->reception->id)->count())->toBe(1);

    // El origen conserva exactamente sus propios registros.
    expect($this->source->locations()->count())->toBe(1)
        ->and($this->source->scheduleItems()->count())->toBe(1)
        ->and($this->source->giftOptions()->count())->toBe(1)
        ->and($this->source->participants()->count())->toBe(1);
});

test('duplicate options must be booleans', function (mixed $value) {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.duplicate', $this->source), ['include_locations' => $value])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('include_locations');

    expect(Event::count())->toBe(1);
})->with([
    'word' => ['yes'],
    'array' => [[true]],
    'number' => [2],
]);

test('a failure while duplicating rolls everything back', function () {
    EventGiftOption::creating(function (): void {
        throw new RuntimeException('Fallo simulado');
    });

    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.duplicate', $this->source), [
            'include_locations' => true,
            'include_schedule' => true,
            'include_gifts' => true,
        ])
        ->assertServerError();

    expect(Event::count())->toBe(1)
        ->and(EventLocation::count())->toBe(1)
        ->and(EventScheduleItem::count())->toBe(1)
        ->and(EventSection::count())->toBe(count(EventSectionKey::cases()));
});

test('an organizer cannot duplicate an event of someone else', function () {
    $this->actingAs(User::factory()->organizer()->create())
        ->postJson(route('admin.events.duplicate', $this->source))
        ->assertNotFound();

    expect(Event::count())->toBe(1);
});

test('duplicating rejects attempts to choose protected fields', function () {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.duplicate', $this->source), ['owner_id' => 999, 'status' => 'published'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['owner_id', 'status']);
});
