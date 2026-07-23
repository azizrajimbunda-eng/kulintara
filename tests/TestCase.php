<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * The only database the suite is ever allowed to touch.
     *
     * RefreshDatabase begins by running migrate:fresh, which drops every
     * table in whatever database is configured. That makes a misconfigured
     * connection destructive rather than merely wrong.
     */
    private const TEST_DATABASE = 'barmm_uas_test';

    /**
     * The only driver the suite is allowed to run on.
     *
     * Production is PostgreSQL, and the suite exists to catch the ways the
     * two engines differ — running it on SQLite would defeat its purpose
     * while still reporting green.
     */
    private const TEST_DRIVER = 'pgsql';

    /**
     * Refuse to run against anything but the designated test database.
     *
     * phpunit.xml sets DB_DATABASE with force="true", but that is not
     * sufficient on its own: PHPUnit applies <env> through putenv() and
     * $_ENV, while Laravel's Env repository also reads $_SERVER, which a
     * shell-exported variable populates. `DB_DATABASE=barmm_uas php artisan
     * test` therefore still reaches the application, and the first test would
     * drop every table in the development database.
     *
     * refreshApplication() runs before setUpTraits(), so this fires before
     * RefreshDatabase can migrate anything.
     */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        // Read the RESOLVED connection, not the raw config array. config()
        // returns the pre-parse value, so an exported DB_URL would leave
        // "barmm_uas_test" sitting in config while Laravel's
        // ConfigurationUrlParser silently repointed the real connection at the
        // DSN's database — the guard would pass and migrate:fresh would drop
        // that one instead. getDatabaseName() reports what will actually be
        // connected to.
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $database = $connection->getDatabaseName();

        // The driver matters as much as the name: an exported
        // DB_CONNECTION=sqlite also resolves a database called
        // "barmm_uas_test", so a name-only check would let the entire suite
        // run green on SQLite — the driver this project deliberately does not
        // test against.
        if ($driver !== self::TEST_DRIVER || $database !== self::TEST_DATABASE) {
            throw new RuntimeException(sprintf(
                'Refusing to run tests against [%s] on the [%s] driver. The suite only '
                .'runs against [%s] on [%s], because its first action is to drop every '
                .'table. Unset any exported DB_DATABASE, DB_CONNECTION or DB_URL, and '
                .'clear a cached config, before running the tests.',
                $database ?? 'null',
                $driver,
                self::TEST_DATABASE,
                self::TEST_DRIVER,
            ));
        }
    }
}
