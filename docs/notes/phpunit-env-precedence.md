# The PHPUnit setting that couldn't protect my database

*An engineering note from [Kulintara](https://github.com/azizrajimbunda-eng/kulintara),
an open source government accounting system. Laravel 12, PHPUnit 12.5, PHP 8.4.*

---

I moved a test suite from SQLite to PostgreSQL, added the setting that was
supposed to make that safe, watched it fail, and only then found out why. The
why is worth writing down, because the setting is one most Laravel developers
would reach for and reasonably assume works.

## Why the suite moved to PostgreSQL

Production ran PostgreSQL. The test suite ran in-memory SQLite, because that is
what the starter kit ships and it is fast.

That divergence turned out to matter. SQLite has no real `DATE` type, so a
`date`-cast Eloquent column round-trips as the string `"Y-m-d 00:00:00"`. Compare
that against a bare `Y-m-d` upper bound and the string comparison quietly drops
same-day rows:

```
SQLite    stored '2026-07-22 00:00:00'   where('date','<=','2026-07-22')  ->  0 rows
Postgres  stored '2026-07-22'            where('date','<=','2026-07-22')  ->  1 row
```

For an accounting system, a date filter that silently drops the last day of a
period is not a rounding error. It is a wrong trial balance. So the suite moved
to the engine production actually uses.

## The problem that created

In-memory SQLite has a safety property nobody thinks about until it is gone:
**the database cannot outlive the process.** Point the suite somewhere wrong and
nothing happens.

A persistent PostgreSQL database is different. Laravel's `RefreshDatabase` trait
opens by running `migrate:fresh`, which **drops every table** in whatever
database is configured. Misconfigure the connection and the suite is no longer
merely wrong — it is destructive.

So `phpunit.xml` pins the connection:

```xml
<env name="DB_CONNECTION" value="pgsql"/>
<env name="DB_DATABASE" value="barmm_uas_test"/>
```

Which raises the obvious question: what happens if someone has `DB_DATABASE`
exported in their shell?

## The fix that looked right

PHPUnit has an answer. Its `<env>` element takes a `force` attribute, and the
source is unambiguous — `TextUI/Configuration/Xml/PhpHandler.php`:

```php
if ($force || getenv($name) === false) {
    putenv("{$name}={$value}");
}

$value = getenv($name);

if ($force || !isset($_ENV[$name])) {
    $_ENV[$name] = $value;
}
```

Without `force`, an existing variable wins. With it, PHPUnit overwrites. So:

```xml
<env name="DB_CONNECTION" value="pgsql" force="true"/>
<env name="DB_DATABASE" value="barmm_uas_test" force="true"/>
```

I wrote a comment calling it load-bearing, and moved on.

## Then I tested it

Rather than trust the reasoning, I pointed the suite at a database that did not
exist and ran it:

```bash
DB_DATABASE=barmm_uas_SHOULD_NOT_BE_TOUCHED php artisan test
```

It passed. All of it.

That is the wrong outcome twice over. The suite should have used
`barmm_uas_test` — and instead it had **created and migrated the database I
invented on the command line.** `force="true"` had done nothing.

## Why it does nothing

Two facts, neither individually surprising, combining badly.

**First: PHP does not put shell variables in `$_ENV`.** That is controlled by
`variables_order` in `php.ini`, whose default is `GPCS` — GET, POST, COOKIE,
SERVER. No `E`. So a shell export reaches `getenv()` and `$_SERVER`, and `$_ENV`
stays empty.

**Second: Laravel does not read `getenv()` first.** It uses phpdotenv, and
`RepositoryBuilder` declares:

```php
private const DEFAULT_ADAPTERS = [
    ServerConstAdapter::class,   // $_SERVER   <- first
    EnvConstAdapter::class,      // $_ENV
];
```

`PutenvAdapter` — the `getenv()` one — is appended after those, and only when
`Env::$putenv` is enabled. `$_SERVER` is read **first**, and first match wins.

Now line them up. PHPUnit's `force="true"` writes to `putenv()` and `$_ENV`. It
never touches `$_SERVER`. Laravel reads `$_SERVER` before either of them.

One command shows the whole thing:

```php
DEMO_VAR=from_shell php -r '
  printf("getenv()  : %s\n", var_export(getenv("DEMO_VAR"), true));
  printf("$_ENV     : %s\n", var_export($_ENV["DEMO_VAR"] ?? null, true));
  printf("$_SERVER  : %s\n", var_export($_SERVER["DEMO_VAR"] ?? null, true));

  putenv("DEMO_VAR=from_putenv");        // what PHPUnit force="true" does
  $_ENV["DEMO_VAR"] = "from_env_const";  // and this

  printf("$_SERVER  : %s\n", var_export($_SERVER["DEMO_VAR"], true));
'
```

```
getenv()  : 'from_shell'
$_ENV     : NULL
$_SERVER  : 'from_shell'
-- after putenv() and $_ENV are overwritten --
$_SERVER  : 'from_shell'      <- untouched, and read first
```

`force="true"` is not broken. It does exactly what it says. It just writes to
two places Laravel consults **after** the one the shell already owns.

## The fix that works

If the configuration layer cannot be trusted to say where the data is going,
ask the connection itself. Laravel resolves a connection through
`ConfigurationUrlParser`, so `DB::connection()` reports what will actually be
connected to — `config()` reports only what was written down.

```php
abstract class TestCase extends BaseTestCase
{
    private const TEST_DATABASE = 'barmm_uas_test';
    private const TEST_DRIVER = 'pgsql';

    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $database = $connection->getDatabaseName();

        if ($driver !== self::TEST_DRIVER || $database !== self::TEST_DATABASE) {
            throw new RuntimeException(sprintf(
                'Refusing to run tests against [%s] on the [%s] driver.',
                $database, $driver,
            ));
        }
    }
}
```

`refreshApplication()` runs **before** `setUpTraits()`, so this fires before
`RefreshDatabase` can migrate anything.

Two details earn their place.

**Reading the resolved connection, not `config()`.** Laravel accepts a `DB_URL`
DSN and parses it at connection time. Check `config('database.connections.pgsql.database')`
and you see `barmm_uas_test` sitting innocently in the array while the real
connection has been repointed at whatever the DSN names. `getDatabaseName()`
reports the truth.

**Checking the driver too.** An exported `DB_CONNECTION=sqlite` also resolves a
database called `barmm_uas_test` — SQLite's config reads the same `DB_DATABASE`.
A name-only check passes, and the entire suite runs green on the one engine
this project deliberately does not test against. Which is where this started.

Both vectors, verified blocked:

```
$ DB_URL=postgres://user@127.0.0.1:5432/barmm_uas php artisan test
Refusing to run tests against [barmm_uas] on the [pgsql] driver.

$ DB_CONNECTION=sqlite php artisan test
Refusing to run tests against [barmm_uas_test] on the [sqlite] driver.
```

No database created, nothing dropped.

## What I take from it

The bug was not `force="true"`. The bug was that I reasoned my way to a fix,
wrote a confident comment next to it, and would have shipped it if I had not
run the one command that could prove me wrong.

Three things generalise:

**A safety mechanism you have not seen fail is not a safety mechanism.** It is
an assumption with good branding. Point it at something harmless and watch it
work before you rely on it.

**Configuration is not the same as connection.** Anything that resolves —
DSNs, service discovery, connection pools — can make the settings file describe
something other than reality. Ask the resolved object.

**Prefer failing loudly to being correct.** The guard does not try to fix a
wrong connection. It refuses to proceed and says exactly which database and
driver it saw. A destructive operation should be hard to reach by accident and
obvious when blocked.

---

*Kulintara is AGPL-3.0 and open source:
[github.com/azizrajimbunda-eng/kulintara](https://github.com/azizrajimbunda-eng/kulintara).
The guard is in [`tests/TestCase.php`](../../tests/TestCase.php).*
