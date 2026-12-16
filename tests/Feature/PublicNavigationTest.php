<?php

use App\Enums\UserRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('guests see the sign in access on the home page', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/Home')
            ->where('canAccessAdmin', false)
            ->missing('auth')
        );
});

test('authorized administrators see the access to their panel', function (UserRole $role) {
    $this->actingAs(User::factory()->withRole($role)->create())
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canAccessAdmin', true)
            ->missing('auth')
        );
})->with([
    'super admin' => [UserRole::SuperAdmin],
    'organizer' => [UserRole::Organizer],
]);

test('accounts without admin permission do not get the panel access', function (User $user) {
    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('canAccessAdmin', false));
})->with([
    'collaborator' => fn () => User::factory()->collaborator()->create(),
    'receptionist' => fn () => User::factory()->receptionist()->create(),
    'inactive super admin' => fn () => User::factory()->superAdmin()->inactive()->create(),
]);

test('the home page only shares the access flag, never user data', function () {
    $admin = User::factory()->superAdmin()->create(['name' => 'Nombre Privado']);

    $response = $this->actingAs($admin)->get(route('home'))->assertOk();
    $page = json_encode($response->viewData('page'));

    expect(array_keys($response->inertiaProps()))->toEqualCanonicalizing(['errors', 'appName', 'canAccessAdmin'])
        ->and($page)->not->toContain('Nombre Privado')
        ->not->toContain($admin->email)
        ->not->toContain('super_admin');
});
