<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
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

        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if ($database !== self::TEST_DATABASE) {
            throw new RuntimeException(sprintf(
                'Refusing to run tests against database [%s] on connection [%s]. '
                .'The suite only runs against [%s], because its first action is to '
                .'drop every table. Unset any exported DB_DATABASE/DB_CONNECTION '
                .'before running the tests.',
                $database ?? 'null',
                $connection,
                self::TEST_DATABASE,
            ));
        }
    }
}
