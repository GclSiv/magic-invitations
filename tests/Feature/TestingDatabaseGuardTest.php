<?php

use Illuminate\Support\Facades\DB;

test('the test database guard accepts the configured isolated database', function () {
    $this->ensureIsolatedTestingDatabase();

    expect(DB::connection()->getDriverName())->toBeIn(['sqlite', 'mysql']);
});

test('the test database guard aborts outside the testing environment', function () {
    $this->app['env'] = 'local';

    expect(fn () => $this->ensureIsolatedTestingDatabase())
        ->toThrow(RuntimeException::class, 'el entorno no es "testing"');
});

test('the test database guard aborts for a persistent sqlite database', function () {
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => database_path('magic_invitations.sqlite'),
    ]);
    DB::purge('sqlite');

    expect(fn () => $this->ensureIsolatedTestingDatabase())
        ->toThrow(RuntimeException::class, 'SQLite solo se permite en memoria');
});
