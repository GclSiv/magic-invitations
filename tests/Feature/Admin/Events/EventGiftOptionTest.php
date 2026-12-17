<?php

use App\Models\Event;
use App\Models\EventGiftOption;
use App\Models\User;

beforeEach(function () {
    $this->organizer = User::factory()->organizer()->create();
    $this->event = Event::factory()->ownedBy($this->organizer)->create();
});

test('an event may offer several gift options', function () {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.gift-options.store', $this->event), [
            'type' => 'gift_registry',
            'title' => 'Mesa de regalos',
            'external_url' => 'https://tienda.example.com/mesa/123',
        ])
        ->assertCreated()
        ->assertJsonPath('data.type_label', 'Mesa de regalos');

    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.gift-options.store', $this->event), [
            'type' => 'envelope',
            'title' => 'Lluvia de sobres',
            'description' => 'Habrá un buzón en la recepción.',
        ])
        ->assertCreated()
        ->assertJsonPath('data.sort_order', 1);

    expect($this->event->giftOptions()->count())->toBe(2);
});

test('a gift option can be disabled and enabled again', function () {
    $option = EventGiftOption::factory()->for($this->event)->create();

    $this->actingAs($this->organizer)
        ->patchJson(route('admin.events.gift-options.update', [$this->event, $option]), ['is_enabled' => false])
        ->assertOk()
        ->assertJsonPath('data.is_enabled', false);

    $this->actingAs($this->organizer)
        ->patchJson(route('admin.events.gift-options.update', [$this->event, $option]), ['is_enabled' => true])
        ->assertOk()
        ->assertJsonPath('data.is_enabled', true);
});

test('gift links must use https', function (string $url) {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.gift-options.store', $this->event), [
            'type' => 'wishlist',
            'title' => 'Lista',
            'external_url' => $url,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('external_url');
})->with([
    'plain http' => ['http://tienda.example.com/lista'],
    'javascript' => ['javascript:alert(1)'],
    'not a url' => ['lista de regalos'],
]);

test('gift texts reject card or bank account numbers', function (string $text) {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.gift-options.store', $this->event), [
            'type' => 'envelope',
            'title' => 'Sobres',
            'description' => $text,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('description');
})->with([
    'card number' => ['Deposita en 4152 3136 0000 0000'],
    'clabe' => ['CLABE 012180001234567891'],
]);

test('another organizer cannot change the gift options', function () {
    $option = EventGiftOption::factory()->for($this->event)->create();

    $this->actingAs(User::factory()->organizer()->create())
        ->patchJson(route('admin.events.gift-options.update', [$this->event, $option]), ['title' => 'Cambiado'])
        ->assertNotFound();

    $this->actingAs(User::factory()->organizer()->create())
        ->deleteJson(route('admin.events.gift-options.destroy', [$this->event, $option]))
        ->assertNotFound();

    $this->assertModelExists($option);
});
