<?php

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

const NEW_PASSPHRASE = 'mi gato duerme bajo la luna llena';

beforeEach(function () {
    $this->withoutVite();
});

/**
 * Envía el formulario de restablecimiento.
 *
 * @param  array<string, mixed>  $overrides
 */
function submitPasswordReset(User $user, string $token, array $overrides = []): TestResponse
{
    return test()->post(route('password.store'), [
        'token' => $token,
        'email' => $user->email,
        'password' => NEW_PASSPHRASE,
        'password_confirmation' => NEW_PASSPHRASE,
        ...$overrides,
    ]);
}

/**
 * Simula un navegador nuevo: sin sesión ni usuario resuelto.
 */
function startFreshBrowser(): void
{
    test()->flushSession();
    Auth::forgetGuards();
}

test('guests can view the forgot password page', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/ForgotPassword'));
});

test('an active account receives a reset link', function () {
    Notification::fake();
    $organizer = User::factory()->organizer()->create(['email' => 'organizer@example.com']);

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => '  ORGANIZER@example.com '])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('status', __('passwords.sent_generic'));

    Notification::assertSentTo($organizer, ResetPassword::class);
});

test('unknown and inactive emails get the same public response without a link', function () {
    Notification::fake();
    $active = User::factory()->organizer()->create();
    $inactive = User::factory()->organizer()->inactive()->create();

    $responses = collect([$active->email, 'nobody@example.com', $inactive->email])
        ->map(function (string $email) {
            $response = $this->from(route('password.request'))
                ->post(route('password.email'), ['email' => $email]);

            return [
                'status' => $response->getStatusCode(),
                'location' => $response->headers->get('Location'),
                'flash' => session('inertia.flash_data'),
                'errors' => session('errors'),
            ];
        });

    expect($responses->unique(fn (array $response) => json_encode($response)))->toHaveCount(1);

    Notification::assertSentTo($active, ResetPassword::class);
    Notification::assertNotSentTo($inactive, ResetPassword::class);
    Notification::assertCount(1);
});

test('reset link requests are rate limited', function () {
    Notification::fake();

    foreach (range(1, 5) as $attempt) {
        $this->post(route('password.email'), ['email' => 'nobody@example.com'])->assertSessionHasNoErrors();
    }

    $this->post(route('password.email'), ['email' => 'nobody@example.com'])
        ->assertSessionHasErrors(['email' => __('passwords.throttled')]);
});

test('the reset page receives the token and the normalized email', function () {
    $this->get(route('password.reset', ['token' => 'example-token', 'email' => 'Organizer@Example.com']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/ResetPassword')
            ->where('token', 'example-token')
            ->where('email', 'organizer@example.com')
        );
});

test('a valid token resets the password with a passphrase', function () {
    Event::fake([PasswordReset::class]);
    $organizer = User::factory()->organizer()->create();
    $previousRememberToken = $organizer->remember_token;
    $token = Password::broker()->createToken($organizer);

    submitPasswordReset($organizer, $token)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'))
        ->assertInertiaFlash('status', __('passwords.reset'));

    $organizer->refresh();

    expect(Hash::check(NEW_PASSPHRASE, $organizer->password))->toBeTrue()
        ->and($organizer->remember_token)->not->toBe($previousRememberToken);

    Event::assertDispatched(PasswordReset::class, fn (PasswordReset $event) => $event->user->is($organizer));
});

test('the new password works and the previous one no longer does', function () {
    $organizer = User::factory()->organizer()->create();

    submitPasswordReset($organizer, Password::broker()->createToken($organizer))->assertRedirect(route('login'));

    $this->post(route('login.store'), ['email' => $organizer->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->post(route('login.store'), ['email' => $organizer->email, 'password' => NEW_PASSPHRASE])
        ->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($organizer);
});

test('an invalid token is rejected without changing the password', function () {
    $organizer = User::factory()->organizer()->create();
    Password::broker()->createToken($organizer);

    submitPasswordReset($organizer, 'invalid-token')
        ->assertSessionHasErrors(['email' => __('passwords.invalid_link')]);

    expect(Hash::check('password', $organizer->fresh()->password))->toBeTrue();
});

test('an expired token is rejected', function () {
    $organizer = User::factory()->organizer()->create();
    $token = Password::broker()->createToken($organizer);

    $this->travel(config('auth.passwords.users.expire') + 1)->minutes();

    submitPasswordReset($organizer, $token)
        ->assertSessionHasErrors(['email' => __('passwords.invalid_link')]);

    expect(Hash::check('password', $organizer->fresh()->password))->toBeTrue();
});

test('a token can only be used once', function () {
    $organizer = User::factory()->organizer()->create();
    $token = Password::broker()->createToken($organizer);

    submitPasswordReset($organizer, $token)->assertRedirect(route('login'));

    submitPasswordReset($organizer, $token, [
        'password' => 'otra frase completamente distinta',
        'password_confirmation' => 'otra frase completamente distinta',
    ])->assertSessionHasErrors(['email' => __('passwords.invalid_link')]);

    expect(Hash::check(NEW_PASSPHRASE, $organizer->fresh()->password))->toBeTrue();
});

test('inactive accounts cannot reset their password', function () {
    $inactive = User::factory()->organizer()->inactive()->create();
    $token = Password::broker()->createToken($inactive);

    submitPasswordReset($inactive, $token)
        ->assertSessionHasErrors(['email' => __('passwords.invalid_link')]);

    expect(Hash::check('password', $inactive->fresh()->password))->toBeTrue();
});

test('weak, mismatched or truncatable passwords are rejected', function (array $overrides, string $expectedError) {
    $organizer = User::factory()->organizer()->create();
    $token = Password::broker()->createToken($organizer);

    submitPasswordReset($organizer, $token, $overrides)
        ->assertSessionHasErrors(['password' => $expectedError]);

    expect(Hash::check('password', $organizer->fresh()->password))->toBeTrue();
})->with([
    'shorter than twelve characters' => [
        ['password' => 'corta-11ch!', 'password_confirmation' => 'corta-11ch!'],
        'El campo contraseña debe tener al menos 12 caracteres.',
    ],
    'confirmation does not match' => [
        ['password_confirmation' => 'una frase que no coincide'],
        'La confirmación de contraseña no coincide.',
    ],
    'longer than the bcrypt byte limit' => [
        ['password' => str_repeat('ñ', 37), 'password_confirmation' => str_repeat('ñ', 37)],
        'El campo contraseña es demasiado largo: admite hasta 72 bytes (las letras acentuadas y los emojis ocupan más de uno).',
    ],
]);

test('resetting the password revokes previously authenticated sessions', function () {
    $organizer = User::factory()->organizer()->create();

    $this->post(route('login.store'), ['email' => $organizer->email, 'password' => 'password']);
    $this->get(route('admin.dashboard'))->assertOk();
    $previousSession = session()->all();

    startFreshBrowser();
    $this->withSession($previousSession)->get(route('admin.dashboard'))->assertOk();

    startFreshBrowser();
    submitPasswordReset($organizer, Password::broker()->createToken($organizer))->assertRedirect(route('login'));

    startFreshBrowser();
    $this->withSession($previousSession)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('resetting the password invalidates previous remember cookies', function () {
    $organizer = User::factory()->organizer()->create();
    $recallerName = Auth::guard('web')->getRecallerName();

    $recaller = $this->post(route('login.store'), [
        'email' => $organizer->email,
        'password' => 'password',
        'remember' => true,
    ])->getCookie($recallerName)->getValue();

    startFreshBrowser();
    $this->withCookie($recallerName, $recaller)->get(route('admin.dashboard'))->assertOk();

    startFreshBrowser();
    $this->defaultCookies = [];
    submitPasswordReset($organizer, Password::broker()->createToken($organizer))->assertRedirect(route('login'));

    startFreshBrowser();
    $this->withCookie($recallerName, $recaller)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('database sessions of the account are deleted after a reset', function () {
    config(['session.driver' => 'database']);
    $organizer = User::factory()->organizer()->create();
    $otherUser = User::factory()->organizer()->create();

    foreach ([$organizer, $otherUser] as $owner) {
        DB::table('sessions')->insert([
            'id' => 'session-of-'.$owner->id,
            'user_id' => $owner->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Pest',
            'payload' => base64_encode(serialize([])),
            'last_activity' => now()->getTimestamp(),
        ]);
    }

    submitPasswordReset($organizer, Password::broker()->createToken($organizer))->assertRedirect(route('login'));

    expect(DB::table('sessions')->where('user_id', $organizer->id)->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $otherUser->id)->exists())->toBeTrue();
});
