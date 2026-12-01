# 0005. Dedicated test database protected by a bootstrap guard

- Status: Accepted
- Date: 2026-12-01

## Context

Automated tests and the Playwright integration backend run migrations (`RefreshDatabase`, `migrate:fresh`). They must never be able to target the development database.

## Decision

Layered protection:

1. `phpunit.xml` forces `APP_ENV=testing`, `DB_CONNECTION=pgsql`, `DB_DATABASE=careerhub_test` and an empty `DB_URL` as both `<server>` and `<env>` entries with `force="true"` (Laravel reads `$_SERVER` first), so shell variables and `.env` cannot override them.
2. `App\Infrastructure\Persistence\TestDatabaseGuard` throws when the environment is `testing` and the connection is not PostgreSQL, the database name does not end in `_test`, `DB_URL` is set, or configuration is cached.
3. The guard runs in `AppServiceProvider::register()` during application bootstrap, before any artisan command, migration or test trait can open a connection.
4. `Tests\TestCase::createApplication()` runs the guard again (and requires `APP_ENV=testing`) before `setUpTraits()`, i.e. before `RefreshDatabase`.
5. The Playwright integration backend runs with `APP_ENV=testing` and `DB_DATABASE=careerhub_test`, so its `migrate:fresh` is guarded. It is started with `php -S` rather than `artisan serve`, because `artisan serve` does not pass `DB_*` variables to its child process.
6. CI database services contain only `careerhub_test`.
7. Production additionally uses `DB::prohibitDestructiveCommands()`.

## Consequences

- A misconfigured run fails fast with a clear message instead of wiping data.
- Unit tests cover the guard rules; a feature test proves `migrate`, `migrate:fresh` and `db:wipe` abort in the testing environment against a non-test database (using a non-existent database name, so a regression cannot cause damage).
- PHPUnit requires PostgreSQL; there is no SQLite fallback.
