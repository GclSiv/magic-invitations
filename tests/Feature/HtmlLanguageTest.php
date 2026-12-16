<?php

use Illuminate\Support\Facades\App;

beforeEach(function () {
    $this->withoutVite();
});

test('the home page is served in spanish with the default configuration', function () {
    expect(App::getLocale())->toBe('es');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<html lang="es">', escape: false);
});

test('the document language follows the application locale', function (string $locale, string $expectedLang) {
    App::setLocale($locale);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee("<html lang=\"{$expectedLang}\">", escape: false);
})->with([
    'spanish' => ['es', 'es'],
    'mexican spanish' => ['es_MX', 'es-MX'],
    'english' => ['en', 'en'],
]);
