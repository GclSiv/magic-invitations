<?php

namespace Tests;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use LazilyRefreshDatabase;

    /**
     * Única base MySQL autorizada para pruebas destructivas.
     */
    public const MYSQL_TEST_DATABASE = 'magic_invitations_test';

    /**
     * Protección previa a cualquier migración o limpieza de pruebas.
     *
     * Se ejecuta antes de `migrate:fresh` y de abrir la transacción de
     * cada prueba. No confía en variables de entorno (que podrían estar
     * cacheadas): consulta a la propia conexión cuál es la base efectiva.
     */
    protected function beforeRefreshingDatabase(): void
    {
        $this->ensureIsolatedTestingDatabase();
    }

    /**
     * Aborta si la conexión no apunta a una base de pruebas aislada.
     *
     * @throws RuntimeException
     */
    protected function ensureIsolatedTestingDatabase(): void
    {
        if (! $this->app->environment('testing')) {
            throw new RuntimeException('Pruebas abortadas: el entorno no es "testing".');
        }

        $connection = DB::connection();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            if ($connection->getDatabaseName() !== ':memory:') {
                throw new RuntimeException('Pruebas abortadas: SQLite solo se permite en memoria.');
            }

            return;
        }

        if ($driver !== 'mysql') {
            throw new RuntimeException("Pruebas abortadas: driver de base de datos no autorizado [{$driver}].");
        }

        $effectiveDatabase = $connection->selectOne('SELECT DATABASE() AS name')?->name;

        if ($effectiveDatabase !== self::MYSQL_TEST_DATABASE) {
            throw new RuntimeException(sprintf(
                'Pruebas abortadas: la conexión MySQL apunta a [%s]; solo se permite [%s].',
                $effectiveDatabase ?? 'ninguna',
                self::MYSQL_TEST_DATABASE,
            ));
        }
    }
}
