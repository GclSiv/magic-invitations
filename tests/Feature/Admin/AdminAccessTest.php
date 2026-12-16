<?php

use App\Enums\Ability;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('administrative roles can open the dashboard', function (UserRole $role) {
    $user = User::factory()->withRole($role)->create(['name' => 'Cuenta de prueba']);

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->where('auth.user.name', 'Cuenta de prueba')
            ->where('auth.user.role', $role->value)
            ->where('auth.user.roleLabel', $role->label())
        );
})->with([
    'super admin' => [UserRole::SuperAdmin],
    'organizer' => [UserRole::Organizer],
]);

test('roles without global privileges get a forbidden page with a safe exit', function (UserRole $role) {
    $this->actingAs(User::factory()->withRole($role)->create())
        ->get(route('admin.dashboard'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Errors/Forbidden')
            ->where('isAuthenticated', true)
        );

    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->assertGuest();
})->with([
    'collaborator' => [UserRole::Collaborator],
    'receptionist' => [UserRole::Receptionist],
]);

test('json clients receive a plain 403 for forbidden admin requests', function () {
    $this->actingAs(User::factory()->receptionist()->create())
        ->getJson(route('admin.dashboard'))
        ->assertForbidden()
        ->assertJsonMissingPath('component');
});

test('each role receives exactly its global capabilities', function (UserRole $role, array $grantedAbilities) {
    $user = User::factory()->withRole($role)->create();

    $effective = collect(Ability::cases())
        ->filter(fn (Ability $ability) => Gate::forUser($user)->allows($ability->value))
        ->map(fn (Ability $ability) => $ability->value)
        ->values()
        ->all();

    expect($effective)->toEqualCanonicalizing($grantedAbilities);
})->with([
    'super admin' => [UserRole::SuperAdmin, [
        'access-admin', 'manage-platform', 'manage-own-events', 'collaborate-on-events', 'validate-event-passes',
    ]],
    'organizer' => [UserRole::Organizer, ['access-admin', 'manage-own-events']],
    'collaborator' => [UserRole::Collaborator, []],
    'receptionist' => [UserRole::Receptionist, []],
]);

test('inactive accounts receive no capability, not even super admins', function (UserRole $role) {
    $user = User::factory()->withRole($role)->inactive()->create();

    foreach (Ability::cases() as $ability) {
        expect(Gate::forUser($user)->allows($ability->value))->toBeFalse();
    }
})->with([
    'super admin' => [UserRole::SuperAdmin],
    'organizer' => [UserRole::Organizer],
]);

test('new accounts start without administrative privileges', function () {
    $user = User::create([
        'name' => 'Cuenta nueva',
        'email' => 'new@example.com',
        'password' => 'una frase de prueba segura',
    ]);

    expect($user->fresh()->role)->toBe(UserRole::Collaborator)
        ->and(Gate::forUser($user->fresh())->allows(Ability::AccessAdmin->value))->toBeFalse();
});

test('authorization fields cannot be mass assigned', function () {
    $user = User::factory()->collaborator()->create();

    $user->fill(['role' => UserRole::SuperAdmin->value, 'is_active' => false, 'last_login_at' => now()])->save();

    $created = User::create([
        'name' => 'Intento de escalamiento',
        'email' => 'escalation@example.com',
        'password' => 'una frase de prueba segura',
        'role' => UserRole::SuperAdmin->value,
    ]);

    expect($user->fresh())
        ->role->toBe(UserRole::Collaborator)
        ->is_active->toBeTrue()
        ->last_login_at->toBeNull()
        ->and($created->fresh()->role)->toBe(UserRole::Collaborator);
});

test('request input cannot escalate privileges during login', function () {
    $collaborator = User::factory()->collaborator()->create();

    $this->post(route('login.store'), [
        'email' => $collaborator->email,
        'password' => 'password',
        'role' => UserRole::SuperAdmin->value,
        'is_active' => true,
    ]);

    expect($collaborator->fresh()->role)->toBe(UserRole::Collaborator);

    $this->get(route('admin.dashboard').'?role=super_admin')->assertForbidden();
});

test('there is no public registration', function () {
    expect(Route::has('register'))->toBeFalse();

    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Intruso',
        'email' => 'intruder@example.com',
        'password' => 'una frase de prueba segura',
        'password_confirmation' => 'una frase de prueba segura',
    ])->assertNotFound();

    expect(User::query()->where('email', 'intruder@example.com')->exists())->toBeFalse();
});
