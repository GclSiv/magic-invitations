<?php

use App\Models\Event;
use App\Models\EventLocation;
use App\Models\EventScheduleItem;
use App\Models\User;

beforeEach(function () {
    $this->organizer = User::factory()->organizer()->create();
    $this->event = Event::factory()->ownedBy($this->organizer)->create();
});

test('an activity is created with its schedule and an icon from the catalog', function () {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.schedule-items.store', $this->event), [
            'title' => 'Vals',
            'scheduled_date' => '2030-05-18',
            'start_time' => '21:00',
            'end_time' => '21:30',
            'icon_key' => 'waltz',
        ])
        ->assertCreated()
        ->assertJsonPath('data.start_time', '21:00')
        ->assertJsonPath('data.end_time', '21:30')
        ->assertJsonPath('data.end_date', '2030-05-18')
        ->assertJsonPath('data.icon_key', 'waltz');
});

test('arbitrary icon markup is rejected', function (string $iconKey) {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.schedule-items.store', $this->event), ['title' => 'Actividad', 'icon_key' => $iconKey])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('icon_key');
})->with([
    'svg' => ['<svg onload="alert(1)"></svg>'],
    'script' => ['<script>alert(1)</script>'],
    'unknown key' => ['fireworks'],
]);

test('an activity may cross midnight when marked as ending the next day', function () {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.schedule-items.store', $this->event), [
            'title' => 'Baile',
            'scheduled_date' => '2030-05-18',
            'start_time' => '22:00',
            'end_time' => '02:00',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('end_time');

    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.schedule-items.store', $this->event), [
            'title' => 'Baile',
            'scheduled_date' => '2030-05-18',
            'start_time' => '22:00',
            'end_time' => '02:00',
            'ends_next_day' => true,
        ])
        ->assertCreated()
        ->assertJsonPath('data.ends_next_day', true)
        ->assertJsonPath('data.end_date', '2030-05-19');
});

test('an activity starting after midnight uses the following date', function () {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.schedule-items.store', $this->event), [
            'title' => 'Tornafiesta',
            'scheduled_date' => '2030-05-19',
            'start_time' => '00:30',
            'end_time' => '01:30',
        ])
        ->assertCreated()
        ->assertJsonPath('data.scheduled_date', '2030-05-19')
        ->assertJsonPath('data.start_time', '00:30');
});

test('inconsistent next day schedules are rejected', function (array $payload) {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.schedule-items.store', $this->event), ['title' => 'Actividad', ...$payload])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('end_time');
})->with([
    'next day without end time' => [['start_time' => '22:00', 'ends_next_day' => true]],
    'longer than 24 hours' => [['start_time' => '22:00', 'end_time' => '23:00', 'ends_next_day' => true]],
    'same start and end' => [['start_time' => '22:00', 'end_time' => '22:00']],
]);

test('a partial update is checked against the stored times', function () {
    $item = EventScheduleItem::factory()->for($this->event)->create(['start_time' => '20:00', 'end_time' => '21:00']);

    $this->actingAs($this->organizer)
        ->patchJson(route('admin.events.schedule-items.update', [$this->event, $item]), ['start_time' => '21:30'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('end_time');

    $this->actingAs($this->organizer)
        ->patchJson(route('admin.events.schedule-items.update', [$this->event, $item]), ['is_enabled' => false])
        ->assertOk()
        ->assertJsonPath('data.is_enabled', false);
});

test('an activity may use a location of the same event only', function () {
    $ownLocation = EventLocation::factory()->for($this->event)->create();
    $foreignLocation = EventLocation::factory()->create();

    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.schedule-items.store', $this->event), [
            'title' => 'Ceremonia',
            'event_location_id' => $ownLocation->id,
        ])
        ->assertCreated()
        ->assertJsonPath('data.event_location_id', $ownLocation->id);

    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.schedule-items.store', $this->event), [
            'title' => 'Intento',
            'event_location_id' => $foreignLocation->id,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('event_location_id');

    expect($this->event->scheduleItems()->count())->toBe(1);
});

test('activities can be reordered and deleted individually', function () {
    [$first, $second] = EventScheduleItem::factory()->count(2)->for($this->event)->sequence(['sort_order' => 0], ['sort_order' => 1])->create();

    $this->actingAs($this->organizer)
        ->putJson(route('admin.events.schedule-items.reorder', $this->event), ['ids' => [$second->id, $first->id]])
        ->assertOk()
        ->assertJsonPath('data.*.id', [$second->id, $first->id]);

    $this->actingAs($this->organizer)
        ->deleteJson(route('admin.events.schedule-items.destroy', [$this->event, $first]))
        ->assertNoContent();

    $this->assertModelMissing($first);
    $this->assertModelExists($second);
});

test('an activity of another event cannot be edited through this event', function () {
    $foreignItem = EventScheduleItem::factory()->create(['title' => 'Ajena']);

    $this->actingAs($this->organizer)
        ->patchJson(route('admin.events.schedule-items.update', [$this->event, $foreignItem]), ['title' => 'Cambiada'])
        ->assertNotFound();

    expect($foreignItem->refresh()->title)->toBe('Ajena');
});
