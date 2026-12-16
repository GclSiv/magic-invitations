<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * Envía el formulario de acceso.
 *
 * @param  array<string, mixed>  $overrides
 */
function attemptLogin(string $email, string $password = 'password', array $overrides = []): TestResponse
{
    return test()->post(route('login.store'), [
        'email' => $email,
        'password' => $password,
        ...$overrides,
    ]);
}

test('guests can view the login page', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
});

test('an active organizer signs in and is sent to the admin dashboard', function () {
    $this->freezeSecond();
    $organizer = User::factory()->organizer()->create();

    attemptLogin($organizer->email)->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($organizer);
    expect($organizer->fresh()->last_login_at?->equalTo(now()))->toBeTrue();
});

test('the email is normalized before authenticating', function () {
    $organizer = User::factory()->organizer()->create(['email' => 'organizer@example.com']);

    attemptLogin('  Organizer@EXAMPLE.com ')->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($organizer);
});

test('a wrong password is rejected without recording a login', function () {
    $organizer = User::factory()->organizer()->create();

    attemptLogin($organizer->email, 'wrong-password')
        ->assertRedirect()
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest();
    expect($organizer->fresh()->last_login_at)->toBeNull();
});

test('an unknown email is rejected with the generic message', function () {
    attemptLogin('nobody@example.com')
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest();
});

test('an inactive account cannot sign in even with the correct password', function () {
    $inactive = User::factory()->superAdmin()->inactive()->create();

    attemptLogin($inactive->email)
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest();
    expect($inactive->fresh()->last_login_at)->toBeNull();
});

test('failed logins do not reveal whether an account exists or is active', function () {
    $active = User::factory()->organizer()->create();
    $inactive = User::factory()->organizer()->inactive()->create();

    $messages = collect([
        [$active->email, 'wrong-password'],
        ['nobody@example.com', 'password'],
        [$inactive->email, 'password'],
    ])->map(function (array $credentials) {
        attemptLogin(...$credentials)->assertStatus(302);

        return json_encode(session('errors'));
    });

    expect($messages->unique())->toHaveCount(1)
        ->and($messages->first())->toContain(json_encode(__('auth.failed')));
});

test('login fields are validated with spanish messages', function (array $payload, array $expectedErrors) {
    $this->post(route('login.store'), $payload)->assertSessionHasErrors($expectedErrors);

    $this->assertGuest();
})->with([
    'missing fields' => [[], [
        'email' => 'El campo correo electrónico es obligatorio.',
        'password' => 'El campo contraseña es obligatorio.',
    ]],
    'malformed email' => [['email' => 'not-an-email', 'password' => 'password'], [
        'email' => 'El campo correo electrónico debe ser una dirección de correo válida.',
    ]],
]);

test('the session id is regenerated after signing in', function () {
    $organizer = User::factory()->organizer()->create();

    $this->get(route('login'));
    $guestSessionId = session()->getId();

    attemptLogin($organizer->email)->assertRedirect(route('admin.dashboard'));

    expect(session()->getId())->not->toBe($guestSessionId);
});

test('the remember option issues a remember cookie only when requested', function () {
    $organizer = User::factory()->organizer()->create();
    $recallerName = Auth::guard('web')->getRecallerName();

    attemptLogin($organizer->email)->assertCookieMissing($recallerName);

    $this->post(route('logout'));

    attemptLogin($organizer->email, overrides: ['remember' => true])->assertCookie($recallerName);
});

test('five failed attempts lock the email and ip until the limit expires', function () {
    $organizer = User::factory()->organizer()->create();

    foreach (range(1, 5) as $attempt) {
        attemptLogin($organizer->email, 'wrong-password')
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
    }

    attemptLogin($organizer->email)->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toStartWith('Demasiados intentos de acceso');
    $this->assertGuest();

    $this->travel(61)->seconds();

    attemptLogin($organizer->email)->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($organizer);
});

test('the lockout is scoped to the email so other accounts can still sign in', function () {
    $locked = User::factory()->organizer()->create();
    $other = User::factory()->organizer()->create();

    foreach (range(1, 5) as $attempt) {
        attemptLogin($locked->email, 'wrong-password');
    }

    attemptLogin($other->email)->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($other);
});

test('a successful login clears the failed attempts counter', function () {
    $organizer = User::factory()->organizer()->create();

    foreach (range(1, 4) as $attempt) {
        attemptLogin($organizer->email, 'wrong-password');
    }

    attemptLogin($organizer->email)->assertRedirect(route('admin.dashboard'));
    $this->post(route('logout'));

    foreach (range(1, 4) as $attempt) {
        attemptLogin($organizer->email, 'wrong-password')
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
    }

    attemptLogin($organizer->email)->assertRedirect(route('admin.dashboard'));
});

test('signed in administrators visiting the login page are redirected to the dashboard', function () {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->get(route('login'))
        ->assertRedirect(route('admin.dashboard'));
});
