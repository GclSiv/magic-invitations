<?php

use App\Enums\EventLocationType;
use App\Models\Event;
use App\Models\EventLocation;
use App\Models\EventScheduleItem;
use App\Models\User;

beforeEach(function () {
    $this->organizer = User::factory()->organizer()->create();
    $this->event = Event::factory()->ownedBy($this->organizer)->create();
});

test('locations can be added with pending address and time', function () {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.locations.store', $this->event), ['type' => 'reception'])
        ->assertCreated()
        ->assertJsonPath('data.type', 'reception')
        ->assertJsonPath('data.type_label', 'Recepción')
        ->assertJsonPath('data.address', null)
        ->assertJsonPath('data.location_time', null)
        ->assertJsonPath('data.is_enabled', true)
        ->assertJsonPath('data.sort_order', 0);

    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.locations.store', $this->event), [
            'type' => 'ceremony',
            'name' => 'Parroquia ficticia',
            'address' => 'Calle Falsa 123',
            'address_references' => 'Frente al parque',
            'latitude' => 19.4326077,
            'longitude' => -99.133208,
            'google_maps_url' => 'https://maps.app.goo.gl/ejemplo',
            'waze_url' => 'https://waze.com/ul?ll=19.43,-99.13',
            'location_date' => '2030-05-18',
            'location_time' => '17:00',
        ])
        ->assertCreated()
        ->assertJsonPath('data.latitude', 19.4326077)
        ->assertJsonPath('data.location_time', '17:00')
        ->assertJsonPath('data.sort_order', 1);

    expect($this->event->locations()->count())->toBe(2);
});

test('a location can be updated partially and disabled', function () {
    $location = EventLocation::factory()->for($this->event)->create(['name' => 'Salón A']);

    $this->actingAs($this->organizer)
        ->patchJson(route('admin.events.locations.update', [$this->event, $location]), [
            'address' => 'Avenida Ficticia 45',
            'is_enabled' => false,
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Salón A')
        ->assertJsonPath('data.address', 'Avenida Ficticia 45')
        ->assertJsonPath('data.is_enabled', false);
});

test('deleting a location keeps the schedule items that used it', function () {
    $location = EventLocation::factory()->for($this->event)->create();
    $item = EventScheduleItem::factory()->for($this->event)->create(['event_location_id' => $location->id]);

    $this->actingAs($this->organizer)
        ->deleteJson(route('admin.events.locations.destroy', [$this->event, $location]))
        ->assertNoContent();

    $this->assertModelMissing($location);
    expect($item->refresh()->event_location_id)->toBeNull();
});

test('invalid coordinates are rejected', function (array $payload, string $field) {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.locations.store', $this->event), ['type' => 'reception', ...$payload])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'latitude out of range' => [['latitude' => 91, 'longitude' => 0], 'latitude'],
    'longitude out of range' => [['latitude' => 0, 'longitude' => -181], 'longitude'],
    'latitude without longitude' => [['latitude' => 19.4], 'longitude'],
    'longitude without latitude' => [['longitude' => -99.1], 'latitude'],
    'too many decimals' => [['latitude' => 19.123456789, 'longitude' => -99.1], 'latitude'],
    'not a number' => [['latitude' => 'norte', 'longitude' => -99.1], 'latitude'],
]);

test('clearing one stored coordinate alone is rejected', function () {
    $location = EventLocation::factory()->for($this->event)->create(['latitude' => 19.4, 'longitude' => -99.1]);

    $this->actingAs($this->organizer)
        ->patchJson(route('admin.events.locations.update', [$this->event, $location]), ['latitude' => null])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['latitude' => 'La latitud y la longitud deben capturarse juntas.']);
});

test('navigation links must be https and from the expected provider', function (string $field, string $url) {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.locations.store', $this->event), ['type' => 'reception', $field => $url])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'google over http' => ['google_maps_url', 'http://maps.google.com/?q=1'],
    'google from another domain' => ['google_maps_url', 'https://google.com.evil.example/maps'],
    'google with credentials' => ['google_maps_url', 'https://user:pass@google.com/maps'],
    'waze from another domain' => ['waze_url', 'https://maps.example.com/waze'],
    'javascript scheme' => ['waze_url', 'javascript:alert(1)'],
]);

test('locations can be reordered and the order rejects foreign or repeated ids', function () {
    [$first, $second] = EventLocation::factory()->count(2)->for($this->event)->sequence(['sort_order' => 0], ['sort_order' => 1])->create();
    $foreign = EventLocation::factory()->create();

    $this->actingAs($this->organizer)
        ->putJson(route('admin.events.locations.reorder', $this->event), ['ids' => [$second->id, $first->id]])
        ->assertOk()
        ->assertJsonPath('data.*.id', [$second->id, $first->id]);

    $this->actingAs($this->organizer)
        ->putJson(route('admin.events.locations.reorder', $this->event), ['ids' => [$first->id, $foreign->id]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ids');

    $this->actingAs($this->organizer)
        ->putJson(route('admin.events.locations.reorder', $this->event), ['ids' => [$first->id, $first->id]])
        ->assertUnprocessable();

    expect($foreign->refresh()->sort_order)->toBe(0)
        ->and($second->refresh()->sort_order)->toBe(0);
});

test('another organizer cannot add locations to the event', function () {
    $this->actingAs(User::factory()->organizer()->create())
        ->postJson(route('admin.events.locations.store', $this->event), ['type' => 'reception'])
        ->assertNotFound();

    expect($this->event->locations()->exists())->toBeFalse();
});

test('location types are restricted to the catalog', function () {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.locations.store', $this->event), ['type' => 'rooftop'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['type' => 'El valor seleccionado en tipo no es válido.']);

    expect(EventLocationType::tryFrom('after_party'))->not->toBeNull();
});
