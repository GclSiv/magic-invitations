<?php

use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('the home route is registered at the site root', function () {
    expect(route('home', absolute: false))->toBe('/');
});

test('guests can view the public home page', function () {
    $this->assertGuest();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/Home')
            ->etc()
        );
});

test('the home page answers inertia visits with a json page object', function () {
    $version = $this->get(route('home'))->viewData('page')['version'];

    $this->get(route('home'), [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) $version,
        'X-Requested-With' => 'XMLHttpRequest',
    ])
        ->assertOk()
        ->assertHeader('X-Inertia', 'true')
        ->assertJsonPath('component', 'Public/Home')
        ->assertJsonPath('url', '/');
});

test('shared props only expose the explicit public allowlist', function () {
    $response = $this->get(route('home'));

    $response->assertInertia(fn (Assert $page) => $page
        ->component('Public/Home')
        ->where('appName', config('app.name'))
        ->where('canAccessAdmin', false)
        ->has('errors')
        ->missing('auth')
        ->missing('config')
        ->missing('env')
    );

    expect(array_keys($response->inertiaProps()))->toEqualCanonicalizing(['errors', 'appName', 'canAccessAdmin']);
});

test('the home page does not leak application secrets', function () {
    config(['app.key' => 'base64:'.base64_encode('magic-invitations-test-secret-ky')]);

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee(config('app.key'), escape: false)
        ->assertDontSee('DB_PASSWORD', escape: false)
        ->assertDontSee('APP_KEY', escape: false);
});
