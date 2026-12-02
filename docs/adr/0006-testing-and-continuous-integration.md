# 0006. Testing and Continuous Integration

- Status: Accepted
- Date: 2026-12-02 (consolidated pre-MVP baseline)
- Consolidates: former ADRs 0005 (2026-12-01, dedicated test database and guard) and 0008 (2026-12-01, testing strategy and CI), and the automated boundary checks of former ADRs 0016 and 0019 (2026-12-02)

## Context

CareerHub is developed with an AI coding agent, so automated checks are the main evidence that changes work and respect the architecture. Automated tests and the full-stack test backend run migrations (`RefreshDatabase`, `migrate:fresh`); they must never be able to target the development database. External providers must not be called by tests.

## Decision

### Test levels

- **Backend:** PHPUnit unit tests (domain, use cases, mappers, guard rules) and feature tests (HTTP, console, PostgreSQL persistence) against `careerhub_test`. There is no SQLite fallback.
- **Frontend:** Vitest and React Testing Library, with MSW for API mocks, covering repositories, mappers, hooks and components.
- **Playwright**, in two separate configurations:
    - `playwright.config.ts`: API mocked with `page.route()`, Vite on port 5173, no backend.
    - `playwright.integration.config.ts`: no API mocks; the real Laravel backend on dedicated port 8001 with a freshly migrated `careerhub_test` and Vite on dedicated port 5174, both with `reuseExistingServer: false`, so the suite never attaches to development servers. The backend launcher also starts a local Reed stub server on port 8002.

### Test database isolation

Layered protection, each layer independent of the others:

1. `phpunit.xml` forces `APP_ENV=testing`, `DB_CONNECTION=pgsql`, `DB_DATABASE=careerhub_test` and an empty `DB_URL` as both `<server>` and `<env>` entries with `force="true"` (Laravel reads `$_SERVER` first), so shell variables and `.env` cannot override them.
2. `App\Infrastructure\Persistence\TestDatabaseGuard` throws when the environment is `testing` and the connection is not PostgreSQL, the database name does not end in `_test`, `DB_URL` is set, or configuration is cached.
3. The guard runs in `AppServiceProvider::register()` during application bootstrap, before any artisan command, migration or test trait can open a connection.
4. `Tests\TestCase::createApplication()` runs the guard again, and requires `APP_ENV=testing`, before `setUpTraits()`, that is, before `RefreshDatabase`.
5. The Playwright integration backend runs with `APP_ENV=testing` and `DB_DATABASE=careerhub_test`, so its `migrate:fresh` is guarded. It is started with `php -S` rather than `artisan serve`, because `artisan serve` does not pass `DB_*` variables to its child process.
6. CI database services contain only `careerhub_test`.
7. Production additionally uses `DB::prohibitDestructiveCommands()` (ADR 0005).

### External providers

- Every test blocks stray HTTP requests. External services (Reed, future AI providers) are replaced by `Http::fake()` with mock responses, MSW handlers, mocked Playwright routes or the local Reed stub server.
- No test or CI job calls a live provider. A live smoke test is explicit opt-in, needs separate approval and never runs in CI.

### Static analysis, formatting and boundary checks

- Backend: Larastan level 8 and Pint (Laravel preset).
- Frontend: ESLint, Prettier and `tsc -b`, plus a production build.
- **Automated architectural dependency checks:** a backend architecture test (ADR 0002) and ESLint import rules in the SPA (ADR 0003). They check dependency boundaries only, and complement human review rather than replacing it.

### Continuous integration

- GitHub Actions runs `backend.yml` (Pint, Larastan, PHPUnit on PostgreSQL), `frontend.yml` (lint, format, type check, Vitest, build, mocked Playwright) and `e2e.yml` (full-stack Playwright against Laravel and PostgreSQL).
- Pull requests are path-filtered on the relevant application directories plus shared configuration (the workflow file itself, `docker-compose.yml`, `docker/**`, root `.env.example`, `.editorconfig`, `.gitattributes`); pushes to `main` always run every workflow.
- CI uses no secrets and calls no external services.

### Quality gates

- Every feature includes relevant automated tests, including negative, authorisation and failure cases.
- All checks above must pass. Checks are never weakened, skipped or suppressed to obtain a pass, and results are reported as they actually are.

## Rationale

- Layered, independent guards mean a single misconfiguration (a shell variable, a cached configuration, a wrong `.env`) fails fast with a clear message instead of wiping development data.
- Two Playwright configurations separate fast UI checks from genuine full-stack journeys, including CSRF and session behaviour that PHPUnit cannot exercise.
- Mocking providers keeps tests deterministic and protects the shared provider quota and credentials.

## Consequences and trade-offs

- PHPUnit requires PostgreSQL.
- Unit tests cover the guard rules; a feature test proves `migrate`, `migrate:fresh` and `db:wipe` abort in the testing environment against a non-test database, using a non-existent database name so that a regression cannot cause damage.
- The full-stack E2E job needs PHP, Node and a PostgreSQL service and is the slowest job.
- Provider behaviour is verified against mock responses, which can differ from the live provider; differences are confined to the provider adapter (ADR 0008).
- GitHub branch protection for `main` (required pull request and CI checks) is recommended; it is a repository setting outside the codebase.
