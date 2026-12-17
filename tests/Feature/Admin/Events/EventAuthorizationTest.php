<?php

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventLocation;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('the event policy grants each role exactly its abilities', function (string $profile, array $expected) {
    $owner = User::factory()->organizer()->create();
    $event = Event::factory()->ownedBy($owner)->create();

    $user = match ($profile) {
        'super admin' => User::factory()->superAdmin()->create(),
        'owner organizer' => $owner,
        'other organizer' => User::factory()->organizer()->create(),
        'collaborator' => User::factory()->collaborator()->create(),
        'receptionist' => User::factory()->receptionist()->create(),
        'inactive super admin' => User::factory()->superAdmin()->inactive()->create(),
        'inactive owner' => tap($owner, fn (User $user) => $user->forceFill(['is_active' => false])->save()),
    };

    $gate = Gate::forUser($user);

    expect([
        'viewAny' => $gate->allows('viewAny', Event::class),
        'create' => $gate->allows('create', Event::class),
        'view' => $gate->allows('view', $event),
        'update' => $gate->allows('update', $event),
        'archive' => $gate->allows('archive', $event),
        'restore' => $gate->allows('restore', $event),
        'duplicate' => $gate->allows('duplicate', $event),
        'forceDelete' => $gate->allows('forceDelete', $event),
    ])->toBe($expected);
})->with([
    'super admin' => ['super admin', ['viewAny' => true, 'create' => true, 'view' => true, 'update' => true, 'archive' => true, 'restore' => true, 'duplicate' => true, 'forceDelete' => false]],
    'owner organizer' => ['owner organizer', ['viewAny' => true, 'create' => true, 'view' => true, 'update' => true, 'archive' => true, 'restore' => true, 'duplicate' => true, 'forceDelete' => false]],
    'other organizer' => ['other organizer', ['viewAny' => true, 'create' => true, 'view' => false, 'update' => false, 'archive' => false, 'restore' => false, 'duplicate' => false, 'forceDelete' => false]],
    'collaborator' => ['collaborator', ['viewAny' => false, 'create' => false, 'view' => false, 'update' => false, 'archive' => false, 'restore' => false, 'duplicate' => false, 'forceDelete' => false]],
    'receptionist' => ['receptionist', ['viewAny' => false, 'create' => false, 'view' => false, 'update' => false, 'archive' => false, 'restore' => false, 'duplicate' => false, 'forceDelete' => false]],
    'inactive super admin' => ['inactive super admin', ['viewAny' => false, 'create' => false, 'view' => false, 'update' => false, 'archive' => false, 'restore' => false, 'duplicate' => false, 'forceDelete' => false]],
    'inactive owner' => ['inactive owner', ['viewAny' => false, 'create' => false, 'view' => false, 'update' => false, 'archive' => false, 'restore' => false, 'duplicate' => false, 'forceDelete' => false]],
]);

test('a super admin manages events of any organizer', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $event = Event::factory()->withDefaultConfiguration()->create(['name' => 'Evento ajeno']);

    $this->actingAs($superAdmin)->getJson(route('admin.events.show', $event))
        ->assertOk()
        ->assertJsonPath('data.is_owner', false);

    $this->actingAs($superAdmin)->patchJson(route('admin.events.update', $event), ['name' => 'Corregido'])
        ->assertOk();

    $this->actingAs($superAdmin)->postJson(route('admin.events.archive', $event))->assertOk();
    $this->actingAs($superAdmin)->postJson(route('admin.events.restore', $event))->assertOk();

    $this->actingAs($superAdmin)->getJson(route('admin.events.index'))
        ->assertOk()
        ->assertJsonPath('data.0.owner.name', $event->owner->name);
});

test('an organizer cannot see or touch events of another organizer', function (string $method, string $routeName) {
    $organizer = User::factory()->organizer()->create();
    $foreignEvent = Event::factory()->withDefaultConfiguration()->create();

    $this->actingAs($organizer)
        ->json($method, route($routeName, $foreignEvent))
        ->assertNotFound();

    expect($foreignEvent->refresh()->status)->toBe(EventStatus::Draft);
})->with([
    'show' => ['GET', 'admin.events.show'],
    'update' => ['PATCH', 'admin.events.update'],
    'archive' => ['POST', 'admin.events.archive'],
    'restore' => ['POST', 'admin.events.restore'],
    'duplicate' => ['POST', 'admin.events.duplicate'],
    'readiness' => ['GET', 'admin.events.readiness'],
    'settings' => ['PATCH', 'admin.events.settings.update'],
    'sections reset' => ['POST', 'admin.events.sections.reset'],
    'add location' => ['POST', 'admin.events.locations.store'],
]);

test('the listing of an organizer only contains and counts their own events', function () {
    $organizer = User::factory()->organizer()->create();
    Event::factory()->ownedBy($organizer)->create(['name' => 'Fiesta propia']);
    Event::factory()->ownedBy($organizer)->archived()->create(['name' => 'Fiesta propia archivada']);
    Event::factory()->count(3)->create(['name' => 'Fiesta ajena']);
    Event::factory()->archived()->create(['name' => 'Fiesta ajena archivada']);

    $this->actingAs($organizer)
        ->getJson(route('admin.events.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('meta.counts.draft', 1)
        ->assertJsonPath('meta.counts.archived', 1)
        ->assertJsonMissingPath('data.0.owner');

    $this->actingAs($organizer)
        ->getJson(route('admin.events.index', ['search' => 'ajena']))
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('meta.counts.draft', 0)
        ->assertJsonPath('meta.counts.archived', 0);
});

test('roles without event management are refused', function (UserRole $role) {
    $event = Event::factory()->create();

    $this->actingAs(User::factory()->withRole($role)->create())
        ->getJson(route('admin.events.index'))
        ->assertForbidden();

    $this->actingAs(User::factory()->withRole($role)->create())
        ->postJson(route('admin.events.store'), ['type' => 'birthday', 'name' => 'Intento'])
        ->assertForbidden();

    $this->actingAs(User::factory()->withRole($role)->create())
        ->getJson(route('admin.events.show', $event))
        ->assertForbidden();

    expect(Event::count())->toBe(1);
})->with([
    'collaborator' => [UserRole::Collaborator],
    'receptionist' => [UserRole::Receptionist],
]);

test('inactive accounts lose access to events', function () {
    $organizer = User::factory()->organizer()->inactive()->create();
    $event = Event::factory()->ownedBy($organizer)->create();

    $this->actingAs($organizer)
        ->getJson(route('admin.events.show', $event))
        ->assertUnauthorized();

    $this->assertGuest();
});

test('guests are refused', function () {
    $event = Event::factory()->create();

    $this->getJson(route('admin.events.index'))->assertUnauthorized();
    $this->getJson(route('admin.events.show', $event))->assertUnauthorized();
    $this->postJson(route('admin.events.store'), ['type' => 'birthday', 'name' => 'Intento'])->assertUnauthorized();
});

test('ownership cannot be chosen or changed by the client', function () {
    $organizer = User::factory()->organizer()->create();
    $victim = User::factory()->organizer()->create();

    $this->actingAs($organizer)
        ->postJson(route('admin.events.store'), [
            'type' => 'birthday',
            'name' => 'Intento',
            'owner_id' => $victim->id,
            'created_by' => $victim->id,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['owner_id', 'created_by']);

    $event = Event::factory()->ownedBy($organizer)->create();

    $this->actingAs($organizer)
        ->patchJson(route('admin.events.update', $event), ['owner_id' => $victim->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('owner_id');

    expect(Event::where('owner_id', $victim->id)->exists())->toBeFalse();
});

test('status and transition dates cannot be manipulated on update', function () {
    $organizer = User::factory()->organizer()->create();
    $event = Event::factory()->ownedBy($organizer)->create();

    $this->actingAs($organizer)
        ->patchJson(route('admin.events.update', $event), ['status' => 'archived', 'archived_at' => now()->toIso8601String()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['status', 'archived_at']);

    expect($event->refresh()->status)->toBe(EventStatus::Draft)
        ->and($event->archived_at)->toBeNull();
});

test('a child record of another event cannot be reached through an authorized event', function () {
    $organizer = User::factory()->organizer()->create();
    $ownEvent = Event::factory()->ownedBy($organizer)->create();
    $foreignLocation = EventLocation::factory()->create(['name' => 'Salón ajeno']);

    $this->actingAs($organizer)
        ->patchJson(route('admin.events.locations.update', [$ownEvent, $foreignLocation]), ['name' => 'Secuestrado'])
        ->assertNotFound();

    $this->actingAs($organizer)
        ->deleteJson(route('admin.events.locations.destroy', [$ownEvent, $foreignLocation]))
        ->assertNotFound();

    expect($foreignLocation->refresh()->name)->toBe('Salón ajeno');
});

test('events are addressed by uuid and never by their internal id', function () {
    $organizer = User::factory()->organizer()->create();
    $event = Event::factory()->ownedBy($organizer)->create();

    $this->actingAs($organizer)
        ->getJson("/admin/eventos/{$event->id}")
        ->assertNotFound();
});

test('an archived event and its nested records cannot be modified', function (string $method, string $routeName, array $payload) {
    $organizer = User::factory()->organizer()->create();
    $event = Event::factory()->ownedBy($organizer)->archived()->withDefaultConfiguration()->create();
    $location = EventLocation::factory()->for($event)->create(['name' => 'Salón archivado']);

    $parameters = str_contains($routeName, '.locations.update') || str_contains($routeName, '.locations.destroy')
        ? [$event, $location]
        : [$event];

    $this->actingAs($organizer)
        ->json($method, route($routeName, $parameters), $payload)
        ->assertForbidden();

    expect($location->refresh()->name)->toBe('Salón archivado')
        ->and($event->locations()->count())->toBe(1)
        ->and($event->settings()->value('welcome_message'))->toBeNull();
})->with([
    'add location' => ['POST', 'admin.events.locations.store', ['type' => 'reception']],
    'edit location' => ['PATCH', 'admin.events.locations.update', ['name' => 'Cambio']],
    'delete location' => ['DELETE', 'admin.events.locations.destroy', []],
    'reorder locations' => ['PUT', 'admin.events.locations.reorder', ['ids' => [1]]],
    'settings' => ['PATCH', 'admin.events.settings.update', ['welcome_message' => 'Hola']],
    'sections reset' => ['POST', 'admin.events.sections.reset', []],
]);

test('owner, creator, status and uuid are never mass assigned', function () {
    $event = new Event;
    $event->fill([
        'name' => 'Evento',
        'owner_id' => 10,
        'created_by' => 11,
        'status' => 'published',
        'uuid' => '0195f2b1-0000-7000-8000-000000000000',
    ]);

    expect($event->getAttributes())->toHaveKey('name')
        ->and($event->getAttributes())->not->toHaveKeys(['owner_id', 'created_by', 'uuid'])
        ->and($event->status->value)->toBe('draft');
});
