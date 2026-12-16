<?php

use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

test('signing out invalidates the session, regenerates the csrf token and returns to login', function () {
    $organizer = User::factory()->organizer()->create();

    $this->post(route('login.store'), ['email' => $organizer->email, 'password' => 'password']);
    $this->assertAuthenticatedAs($organizer);

    session()->put('admin-marker', 'present');
    $sessionId = session()->getId();
    $csrfToken = session()->token();

    $this->post(route('logout'))->assertRedirect(route('login'));

    $this->assertGuest();
    expect(session()->getId())->not->toBe($sessionId)
        ->and(session()->token())->not->toBe($csrfToken)
        ->and(session()->has('admin-marker'))->toBeFalse();

    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

test('signing out is not available through get', function () {
    $this->actingAs(User::factory()->organizer()->create())
        ->get('/logout')
        ->assertMethodNotAllowed();

    $this->assertAuthenticated();
});

test('guests cannot reach the admin area', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

    $this->assertGuest();
});
