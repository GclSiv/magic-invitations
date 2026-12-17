<?php

use App\Enums\EventParticipantRole;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\User;

beforeEach(function () {
    $this->organizer = User::factory()->organizer()->create();
    $this->event = Event::factory()->ownedBy($this->organizer)->create(['celebrant_name' => 'Festejada Ficticia']);
});

test('several people may share a role and no role is mandatory', function () {
    foreach (['Madrina Uno', 'Madrina Dos'] as $name) {
        $this->actingAs($this->organizer)
            ->postJson(route('admin.events.participants.store', $this->event), ['role' => 'godmother', 'name' => $name])
            ->assertCreated()
            ->assertJsonPath('data.role_label', 'Madrina');
    }

    expect($this->event->participants()->where('role', 'godmother')->count())->toBe(2)
        ->and($this->event->participants()->whereIn('role', ['father', 'mother'])->exists())->toBeFalse();
});

test('a participant can be edited and hidden', function () {
    $participant = EventParticipant::factory()->for($this->event)->create(['name' => 'Anfitrión Ficticio']);

    $this->actingAs($this->organizer)
        ->patchJson(route('admin.events.participants.update', [$this->event, $participant]), [
            'name' => 'Anfitriona Ficticia',
            'is_visible' => false,
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Anfitriona Ficticia')
        ->assertJsonPath('data.is_visible', false);
});

test('a custom role requires its own label', function () {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.participants.store', $this->event), ['role' => 'custom', 'name' => 'Persona'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['custom_label' => 'El papel personalizado requiere una etiqueta.']);

    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.participants.store', $this->event), [
            'role' => 'custom',
            'name' => 'Persona',
            'custom_label' => 'Chambelán de honor',
        ])
        ->assertCreated()
        ->assertJsonPath('data.display_label', 'Chambelán de honor');
});

test('the main celebrant name is not duplicated as a participant', function () {
    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.participants.store', $this->event), [
            'role' => 'celebrant',
            'name' => ' festejada ficticia ',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->actingAs($this->organizer)
        ->postJson(route('admin.events.participants.store', $this->event), [
            'role' => 'celebrant',
            'name' => 'Hermana Gemela Ficticia',
        ])
        ->assertCreated();
});

test('participants can be reordered', function () {
    $participants = EventParticipant::factory()->count(3)->for($this->event)
        ->sequence(['sort_order' => 0], ['sort_order' => 1], ['sort_order' => 2])
        ->create();
    $newOrder = $participants->pluck('id')->reverse()->values()->all();

    $this->actingAs($this->organizer)
        ->putJson(route('admin.events.participants.reorder', $this->event), ['ids' => $newOrder])
        ->assertOk()
        ->assertJsonPath('data.*.id', $newOrder);
});

test('a participant can be removed from the draft', function () {
    $participant = EventParticipant::factory()->for($this->event)->create(['role' => EventParticipantRole::Father]);

    $this->actingAs($this->organizer)
        ->deleteJson(route('admin.events.participants.destroy', [$this->event, $participant]))
        ->assertNoContent();

    $this->assertModelMissing($participant);
});
