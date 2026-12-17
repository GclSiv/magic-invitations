<?php

use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Carbon;

test('the countdown distinguishes its states in the event time zone', function (?string $date, ?string $time, string $nowUtc, array $expected) {
    $this->travelTo(Carbon::parse($nowUtc, 'UTC'));

    $event = Event::factory()->make([
        'event_date' => $date,
        'event_time' => $time,
        'timezone' => 'America/Mexico_City',
    ]);

    expect($event->countdown())->toMatchArray($expected);
})->with([
    'no date configured' => [null, null, '2027-01-20 12:00:00', [
        'state' => 'unscheduled', 'starts_at_utc' => null, 'days_remaining' => null, 'is_past' => false, 'local_today' => '2027-01-20',
    ]],
    'date without time' => ['2027-01-30', null, '2027-01-20 12:00:00', [
        'state' => 'date_only', 'event_time' => null, 'starts_at_utc' => null, 'days_remaining' => 10, 'is_past' => false,
    ]],
    'date without time, late evening in mexico city' => ['2027-01-30', null, '2027-01-30 03:00:00', [
        'state' => 'date_only', 'local_today' => '2027-01-29', 'days_remaining' => 1, 'is_past' => false,
    ]],
    'date without time, on the event day' => ['2027-01-30', null, '2027-01-31 05:59:00', [
        'state' => 'date_only', 'local_today' => '2027-01-30', 'days_remaining' => 0, 'is_past' => false,
    ]],
    'date without time, the next local day' => ['2027-01-30', null, '2027-01-31 06:00:00', [
        'state' => 'past', 'local_today' => '2027-01-31', 'days_remaining' => null, 'is_past' => true,
    ]],
    'date and time' => ['2027-01-30', '19:00', '2027-01-20 12:00:00', [
        'state' => 'scheduled', 'event_time' => '19:00', 'starts_at_utc' => '2027-01-31T01:00:00Z', 'days_remaining' => 10, 'is_past' => false,
    ]],
    'date and time, one second before' => ['2027-01-30', '19:00', '2027-01-31 00:59:59', [
        'state' => 'scheduled', 'local_today' => '2027-01-30', 'days_remaining' => 0, 'is_past' => false,
    ]],
    'date and time, already started' => ['2027-01-30', '19:00', '2027-01-31 01:00:00', [
        'state' => 'past', 'days_remaining' => null, 'is_past' => true,
    ]],
]);

test('the countdown is part of the event contract', function () {
    $this->travelTo(Carbon::parse('2027-01-20 12:00:00', 'UTC'));
    $organizer = User::factory()->organizer()->create();
    $event = Event::factory()->ownedBy($organizer)->create([
        'event_date' => '2027-01-30',
        'event_time' => null,
        'timezone' => 'America/Mexico_City',
    ]);

    $this->actingAs($organizer)
        ->getJson(route('admin.events.show', $event))
        ->assertOk()
        ->assertJsonPath('data.event_time', null)
        ->assertJsonPath('data.starts_at_utc', null)
        ->assertJsonPath('data.countdown', [
            'state' => 'date_only',
            'event_date' => '2027-01-30',
            'event_time' => null,
            'timezone' => 'America/Mexico_City',
            'starts_at_utc' => null,
            'local_today' => '2027-01-20',
            'days_remaining' => 10,
            'is_past' => false,
        ]);

    $this->actingAs($organizer)
        ->getJson(route('admin.events.index'))
        ->assertOk()
        ->assertJsonPath('data.0.countdown.state', 'date_only');
});
