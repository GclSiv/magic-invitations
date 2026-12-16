<?php

use App\Enums\UserRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('the admin area shares only the allowed user fields', function () {
    $admin = User::factory()->superAdmin()->create();

    $response = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

    $auth = $response->inertiaProps('auth');

    expect(array_keys($auth))->toEqualCanonicalizing(['user', 'can'])
        ->and(array_keys($auth['user']))->toEqualCanonicalizing(['id', 'name', 'role', 'roleLabel'])
        ->and(array_keys($response->inertiaProps()))->toEqualCanonicalizing(['errors', 'appName', 'auth']);
});

test('the admin payload never contains secrets or credentials', function () {
    config(['app.key' => 'base64:'.base64_encode('magic-invitations-test-secret-ky')]);
    $admin = User::factory()->superAdmin()->create();

    $response = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    $page = json_encode($response->viewData('page'));

    expect($page)
        ->not->toContain($admin->password)
        ->not->toContain((string) $admin->remember_token)
        ->not->toContain($admin->email)
        ->not->toContain(config('app.key'))
        ->not->toContain('password')
        ->not->toContain('remember_token')
        ->not->toContain('DB_PASSWORD');
});

test('shared capabilities match the gates for each role', function (UserRole $role, array $expected) {
    $this->actingAs(User::factory()->withRole($role)->create())
        ->get(route('admin.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.can', $expected));
})->with([
    'super admin' => [UserRole::SuperAdmin, [
        'access-admin' => true,
        'manage-platform' => true,
        'manage-own-events' => true,
        'collaborate-on-events' => true,
        'validate-event-passes' => true,
    ]],
    'organizer' => [UserRole::Organizer, [
        'access-admin' => true,
        'manage-platform' => false,
        'manage-own-events' => true,
        'collaborate-on-events' => false,
        'validate-event-passes' => false,
    ]],
]);

test('public pages keep their minimal props for signed in administrators', function () {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/Home')
            ->missing('auth')
        );
});

test('authentication pages do not receive administrative data', function (string $routeName) {
    $response = $this->get(route($routeName))->assertOk();

    expect(array_keys($response->inertiaProps()))->toEqualCanonicalizing(['errors', 'appName']);
})->with(['login', 'password.request']);
