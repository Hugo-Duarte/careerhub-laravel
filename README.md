# CareerHub

CareerHub is an independent, work-in-progress portfolio project: a personal job-search assistant built to demonstrate full-stack software engineering, responsible AI-assisted delivery and, in later iterations, AI application engineering.

## Current status

- Implemented: Laravel REST API and React SPA foundation, seeded-account Sanctum authentication, protected routes, PostgreSQL integration, automated tests and GitHub Actions.
- Planned: professional profiles, Reed job search, saved and manual vacancies, deterministic suitability checks and application tracking.
- Deferred: LLM assessments, embeddings, retrieval-augmented generation (RAG) and bounded tool calling. No AI-powered product features are implemented yet.

## Architecture and engineering approach

The backend follows Clean Architecture with invokable controllers, application use cases, DTOs, repository contracts and infrastructure adapters. The frontend uses React, TypeScript, Tailwind CSS, React Router and TanStack React Query, with feature-based organisation, typed API DTOs and repository interfaces. PostgreSQL 18 runs locally in Docker, with pgvector available for future retrieval work.

Claude Code assists with planning, implementation and testing. Architectural decisions, acceptance criteria, code review and approval remain the engineering owner's responsibility.

See [application architecture](docs/ARCHITECTURE.md) and [architecture decision records](docs/adr/README.md) for details.

## Data and external services

Use synthetic data for demonstrations and automated tests. Never commit personal CVs, credentials or real job-provider response fixtures. Reed integration is planned; use your own authorised API credentials and verify applicable storage, redistribution and service terms before using live data. CareerHub is independent of Reed and is not an official Reed product.

## Prerequisites

- PHP 8.4 with `pdo_pgsql`, Composer 2
- Node.js 26 (development and CI baseline) and npm
- Docker Desktop (for PostgreSQL)

## Setup

```sh
# 1. Database (loopback only, port 5432)
cp .env.example .env              # choose a local-only POSTGRES_PASSWORD
docker compose up -d              # creates databases careerhub and careerhub_test

# 2. Backend
cd backend
composer install
cp .env.example .env              # DB_PASSWORD must match POSTGRES_PASSWORD
php artisan key:generate
php artisan migrate               # development database (careerhub)
# Set DEMO_USER_NAME, DEMO_USER_EMAIL and DEMO_USER_PASSWORD (12+ characters) in backend/.env, then:
php artisan db:seed --class=DemoUserSeeder   # creates/updates the demo account (local/testing only)
php artisan serve                 # http://127.0.0.1:8000

# 3. Frontend (second terminal)
cd frontend
npm ci
npm run dev                       # http://127.0.0.1:5173, proxies /api and /sanctum to :8000
```

Open the app at `http://127.0.0.1:5173` (not `localhost`): session cookies are host-only and Sanctum only treats `127.0.0.1:5173` as the first-party SPA. Sign in with the demo account. There is no public registration; the demo credentials live only in your git-ignored `backend/.env`. See [ADR 0011](docs/adr/0011-mvp-authentication.md).

## Quality checks

| Area | Command (run inside the folder) | Needs PostgreSQL |
|---|---|---|
| Backend style (Pint) | `composer lint` (fix: `composer format`) | no |
| Backend static analysis (Larastan level 8) | `composer analyse` | no |
| Backend tests (PHPUnit) | `composer test` | yes (`careerhub_test`) |
| Frontend lint / format | `npm run lint`, `npm run format:check` | no |
| Frontend type check / build | `npm run typecheck`, `npm run build` | no |
| Frontend unit/component tests (Vitest + MSW) | `npm test` | no |
| E2E, mocked API (Playwright) | `npx playwright install chromium` once, then `npm run test:e2e` | no |
| E2E, real Laravel + PostgreSQL | `npm run test:e2e:integration` | yes (`careerhub_test`) |

The integration E2E suite starts its own servers on dedicated ports (Laravel `127.0.0.1:8001`, Vite `127.0.0.1:5174`), runs `migrate:fresh` on `careerhub_test`, seeds a demo account with a random per-run password (never committed), and never reuses running dev servers. It needs `backend/.env` (for `APP_KEY` and DB credentials). The launcher finds the real PHP executable even when `php` is a `.bat` shim (e.g. Laravel Herd on Windows); set `PHP_BINARY` to override.

## Test database safety

Tests can only run against a database whose name ends in `_test`:

- `phpunit.xml` forces `APP_ENV=testing` and `DB_DATABASE=careerhub_test`.
- In the `testing` environment the backend refuses to boot (before any migration, `RefreshDatabase` or `db:wipe`) unless the connection is PostgreSQL, the database name ends in `_test`, `DB_URL` is empty and config is not cached. See [ADR 0005](docs/adr/0005-dedicated-test-database-and-guard.md).

If a run reports cached configuration, run `php artisan config:clear`.

## CI

GitHub Actions workflows in `.github/workflows/`: `backend.yml` (Pint, Larastan, PHPUnit on PostgreSQL), `frontend.yml` (lint, format, type check, Vitest, build, mocked Playwright) and `e2e.yml` (Playwright against real Laravel + PostgreSQL). No secrets are used and no external services are called.

## Licence

CareerHub's own source code is available under the [MIT licence](LICENSE). Third-party dependencies and external services retain their own licences and terms; this licence does not grant rights to third-party vacancy data or branding.
