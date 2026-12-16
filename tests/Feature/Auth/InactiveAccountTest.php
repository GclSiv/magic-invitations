<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * Inicia sesión mediante el formulario real.
 */
function signInThroughForm(User $user, bool $remember = false): TestResponse
{
    return test()->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
        'remember' => $remember,
    ]);
}

/**
 * Simula un navegador nuevo: sin sesión ni usuario resuelto.
 */
function forgetBrowserSession(): void
{
    test()->flushSession();
    Auth::forgetGuards();
}

test('an account deactivated during its session loses access on the next request', function () {
    $organizer = User::factory()->organizer()->create();

    signInThroughForm($organizer);
    $this->get(route('admin.dashboard'))->assertOk();
    $csrfToken = session()->token();

    $organizer->forceFill(['is_active' => false])->save();
    Auth::forgetGuards();

    $this->get(route('admin.dashboard'))
        ->assertRedirect(route('login'))
        ->assertInertiaFlash('status', __('auth.unavailable'));

    $this->assertGuest();
    expect(session()->token())->not->toBe($csrfToken);

    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
});

test('inertia visits from a deactivated account are redirected to login', function () {
    $organizer = User::factory()->organizer()->create();

    signInThroughForm($organizer);
    $version = $this->get(route('admin.dashboard'))->viewData('page')['version'];

    $organizer->forceFill(['is_active' => false])->save();
    Auth::forgetGuards();

    $this->get(route('admin.dashboard'), [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) $version,
        'X-Requested-With' => 'XMLHttpRequest',
    ])->assertRedirect(route('login'));

    $this->assertGuest();
});

test('json requests from a deactivated account receive 401', function () {
    $organizer = User::factory()->organizer()->create();

    signInThroughForm($organizer);
    $organizer->forceFill(['is_active' => false])->save();
    Auth::forgetGuards();

    $this->getJson(route('admin.dashboard'))
        ->assertUnauthorized()
        ->assertJsonPath('message', __('auth.unavailable'));

    $this->assertGuest();
});

test('a remember cookie cannot restore access to a deactivated account', function () {
    $organizer = User::factory()->organizer()->create();
    $recallerName = Auth::guard('web')->getRecallerName();

    $recaller = signInThroughForm($organizer, remember: true)->getCookie($recallerName)->getValue();

    forgetBrowserSession();
    $this->withCookie($recallerName, $recaller)->get(route('admin.dashboard'))->assertOk();

    $organizer->forceFill(['is_active' => false])->save();
    Auth::forgetGuards();

    forgetBrowserSession();
    $this->withCookie($recallerName, $recaller)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
