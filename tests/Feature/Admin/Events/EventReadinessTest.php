<?php

use App\Enums\EventLocationType;
use App\Enums\EventSectionKey;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventGiftOption;
use App\Models\EventLocation;
use App\Models\EventParticipant;
use App\Models\EventScheduleItem;
use App\Models\EventSection;
use App\Models\User;
use App\Services\EventReadinessService;

beforeEach(function () {
    $this->organizer = User::factory()->organizer()->create();
});

test('a new draft reports its pending required items', function () {
    $event = Event::factory()->ownedBy($this->organizer)->withDefaultConfiguration()->create();

    $response = $this->actingAs($this->organizer)
        ->getJson(route('admin.events.readiness', $event))
        ->assertOk()
        ->assertJsonPath('data.ready_for_review', false)
        ->assertJsonStructure(['data' => [
            'percentage', 'completed', 'total', 'required_pending', 'optional_pending',
            'sections', 'modules_pending', 'ready_for_review',
        ]]);

    $pending = collect($response->json('data.required_pending'))->pluck('key');

    expect($pending)->toContain('general.celebrant_name', 'general.event_date', 'locations.primary', 'gifts.options')
        ->and($pending)->not->toContain('general.name', 'general.timezone', 'general.event_time')
        ->and(collect($response->json('data.optional_pending'))->pluck('key'))->toContain('general.event_time')
        ->and(collect($response->json('data.publication_pending'))->pluck('key')->all())->toBe(['rsvp.deadline'])
        ->and($response->json('data.draft_requirements.*.status'))->toBe(['complete', 'complete', 'complete'])
        ->and($response->json('data.completed'))->toBe(0)
        ->and($response->json('data.percentage'))->toBe(0);
});

test('modules that do not exist yet are reported without counting', function () {
    $event = Event::factory()->ownedBy($this->organizer)->withDefaultConfiguration()->create();

    $result = app(EventReadinessService::class)->evaluate($event);
    $sections = collect($result['sections'])->keyBy('key');

    expect($sections['cover']['status'])->toBe('module_pending')
        ->and($sections['envelope']['status'])->toBe('module_pending')
        ->and(collect($result['modules_pending'])->pluck('key')->all())->toBe(['media', 'templates', 'guests', 'publication']);
});

test('a fully configured event within the current scope is ready for review', function () {
    $event = Event::factory()->ownedBy($this->organizer)->withGeneralInformation()->withDefaultConfiguration()->create([
        'description' => 'Descripción',
        'capacity' => 100,
    ]);
    $event->settings->update([
        'welcome_message' => 'Bienvenidos',
        'presentation_message' => 'Presentación',
        'farewell_message' => 'Gracias',
        'dress_code_title' => 'Formal',
        'rsvp_message' => 'Confirma',
    ]);
    $ceremony = EventLocation::factory()->for($event)->ofType(EventLocationType::Ceremony)->create(['google_maps_url' => 'https://maps.app.goo.gl/a']);
    EventLocation::factory()->for($event)->ofType(EventLocationType::Reception)->create(['latitude' => 19.4, 'longitude' => -99.1]);
    EventParticipant::factory()->for($event)->create();
    EventScheduleItem::factory()->for($event)->create(['event_location_id' => $ceremony->id]);
    EventGiftOption::factory()->for($event)->create();

    $result = app(EventReadinessService::class)->evaluate($event);

    expect($result['percentage'])->toBe(100)
        ->and($result['completed'])->toBe($result['total'])
        ->and($result['required_pending'])->toBe([])
        ->and($result['optional_pending'])->toBe([])
        ->and($result['ready_for_review'])->toBeTrue();

    // Estar listo no publica el evento.
    expect($event->refresh()->status)->toBe(EventStatus::Draft);
});

test('disabled optional sections do not penalize progress', function () {
    $event = Event::factory()->ownedBy($this->organizer)->withGeneralInformation()->withDefaultConfiguration()->create();
    $service = app(EventReadinessService::class);

    $before = $service->evaluate($event);

    EventSection::where('event_id', $event->id)
        ->whereIn('section_key', ['gifts', 'family', 'farewell'])
        ->update(['is_enabled' => false]);

    $after = $service->evaluate($event->refresh());
    $sections = collect($after['sections'])->keyBy('key');

    expect($after['total'])->toBe($before['total'] - 3)
        ->and($after['completed'])->toBe($before['completed'])
        ->and($after['percentage'])->toBeGreaterThan($before['percentage'])
        ->and($sections['gifts']['status'])->toBe('disabled')
        ->and($sections['gifts']['pending'])->toBe([])
        ->and(collect($after['required_pending'])->pluck('key'))->not->toContain('gifts.options', 'family.participants', 'farewell.message');
});

test('incomplete sections list their pending items', function () {
    $event = Event::factory()->ownedBy($this->organizer)->withGeneralInformation()->withDefaultConfiguration()->create();
    EventLocation::factory()->for($event)->ofType(EventLocationType::Reception)->withoutAddress()->create();
    EventScheduleItem::factory()->for($event)->create(['start_time' => null]);

    $sections = collect(app(EventReadinessService::class)->evaluate($event)['sections'])->keyBy('key');

    expect($sections['reception']['status'])->toBe('incomplete')
        ->and($sections['reception']['pending'])->toBe(['reception.location'])
        ->and($sections['schedule']['pending'])->toBe(['schedule.times'])
        ->and($sections['countdown']['status'])->toBe('complete');
});

test('the percentage never divides by zero', function () {
    $event = Event::factory()->ownedBy($this->organizer)->create();
    $service = new class extends EventReadinessService
    {
        protected function items(Event $event, array $enabledSections): array
        {
            return [];
        }
    };

    $result = $service->evaluate($event);

    expect($result['percentage'])->toBe(0)
        ->and($result['total'])->toBe(0)
        ->and($result['ready_for_review'])->toBeFalse();
});

test('an event without stored sections is evaluated with the defaults', function () {
    $event = Event::factory()->ownedBy($this->organizer)->create();

    $result = app(EventReadinessService::class)->evaluate($event);

    expect(collect($result['sections'])->pluck('is_enabled')->unique()->all())->toBe([true])
        ->and($result['sections'])->toHaveCount(count(EventSectionKey::cases()));
});

test('another organizer cannot read the progress of an event', function () {
    $event = Event::factory()->withDefaultConfiguration()->create();

    $this->actingAs($this->organizer)
        ->getJson(route('admin.events.readiness', $event))
        ->assertNotFound();
});

/**
 * Evento con toda la información de revisión, salvo lo que cada prueba quite.
 */
function eventReadyForReview(User $owner): Event
{
    $event = Event::factory()->ownedBy($owner)->withGeneralInformation()->withDefaultConfiguration()->create();
    $event->settings->update([
        'presentation_message' => 'Presentación',
        'farewell_message' => 'Gracias',
        'dress_code_title' => 'Formal',
    ]);
    EventParticipant::factory()->for($event)->create();
    EventScheduleItem::factory()->for($event)->create();
    EventGiftOption::factory()->for($event)->create();

    return $event;
}

/**
 * Deshabilita las secciones indicadas.
 *
 * @param  list<string>  $keys
 */
function disableEventSections(Event $event, array $keys): void
{
    EventSection::where('event_id', $event->id)->whereIn('section_key', $keys)->update(['is_enabled' => false]);
}

test('an unconfirmed event time does not block the review and is never replaced by midnight', function () {
    $event = eventReadyForReview($this->organizer);
    $event->update(['event_time' => null]);
    EventLocation::factory()->for($event)->ofType(EventLocationType::Ceremony)->create();
    EventLocation::factory()->for($event)->ofType(EventLocationType::Reception)->create();

    $result = app(EventReadinessService::class)->evaluate($event->refresh());

    expect($result['ready_for_review'])->toBeTrue()
        ->and(collect($result['optional_pending'])->pluck('key'))->toContain('general.event_time')
        ->and($event->event_time)->toBeNull()
        ->and($event->startsAt())->toBeNull();
});

test('an event without ceremony is not penalized when that section is disabled', function () {
    $event = eventReadyForReview($this->organizer);
    EventLocation::factory()->for($event)->ofType(EventLocationType::Reception)->create();

    $service = app(EventReadinessService::class);

    expect(collect($service->evaluate($event)['required_pending'])->pluck('key')->all())->toBe(['ceremony.location']);

    disableEventSections($event, ['ceremony']);
    $result = $service->evaluate($event->refresh());

    expect($result['required_pending'])->toBe([])
        ->and($result['ready_for_review'])->toBeTrue();
});

test('an event without reception is not penalized when that section is disabled', function () {
    $event = eventReadyForReview($this->organizer);
    EventLocation::factory()->for($event)->ofType(EventLocationType::Civil)->create();
    disableEventSections($event, ['reception']);

    $result = app(EventReadinessService::class)->evaluate($event);

    expect($result['required_pending'])->toBe([])
        ->and($result['ready_for_review'])->toBeTrue();
});

test('no location is required when every location section is disabled', function () {
    $event = eventReadyForReview($this->organizer);
    disableEventSections($event, ['ceremony', 'reception', 'locations']);

    $result = app(EventReadinessService::class)->evaluate($event);
    $sections = collect($result['sections'])->keyBy('key');

    expect($result['ready_for_review'])->toBeTrue()
        ->and($sections['locations']['status'])->toBe('disabled')
        ->and(collect($result['required_pending'])->pluck('key'))->not->toContain('locations.primary');
});

test('the locations section alone still requires a located address', function () {
    $event = eventReadyForReview($this->organizer);
    disableEventSections($event, ['ceremony', 'reception']);
    EventLocation::factory()->for($event)->withoutAddress()->create();

    $result = app(EventReadinessService::class)->evaluate($event);

    expect(collect($result['required_pending'])->pluck('key')->all())->toBe(['locations.primary'])
        ->and($result['ready_for_review'])->toBeFalse();
});

test('the rsvp deadline is a publication requirement that does not block the review', function () {
    $event = eventReadyForReview($this->organizer);
    $event->update(['rsvp_deadline' => null]);
    disableEventSections($event, ['ceremony', 'reception', 'locations']);
    $service = app(EventReadinessService::class);

    $result = $service->evaluate($event->refresh());

    expect($result['ready_for_review'])->toBeTrue()
        ->and(collect($result['publication_pending'])->pluck('key')->all())->toBe(['rsvp.deadline']);

    $event->settings->update(['rsvp_enabled' => false]);
    $withoutRsvp = $service->evaluate($event->refresh());

    expect($withoutRsvp['publication_pending'])->toBe([])
        ->and($withoutRsvp['total'])->toBe($result['total'] - 1);
});
