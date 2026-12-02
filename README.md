# CareerHub

A personal job-search assistant built as a portfolio project: a Laravel REST API and an independent React single-page application. It demonstrates full-stack engineering and a responsible, AI-assisted development workflow.

> **Status:** work in progress. The foundation, authentication and professional profiles are complete; job-search features are next.

## Features

**Implemented:**

- Laravel REST API and React SPA foundation, with a health endpoint (`GET /api/health`)
- Sanctum SPA cookie authentication for a seeded demo account: protected routes, login rate limiting, no public registration
- Professional profiles: headline, skills, employment history and job preferences, created and edited in the SPA
- PostgreSQL 18 in Docker, with an isolated and guarded test database
- Automated tests (PHPUnit, Vitest, Playwright) and GitHub Actions CI

**Planned (current MVP):**

- Job search via the Reed API for MVP, additional APIs after
- Saved and manually added jobs
- Deterministic suitability checks (pass / fail / unknown)
- Application tracking

**Deferred:**

- LLM assessments, embeddings, retrieval-augmented generation (RAG) and bounded tool calling. No AI-powered product features exist yet, and the AI provider is undecided.

## Technology stack

| Area     | Technologies                                                                                        |
| -------- | --------------------------------------------------------------------------------------------------- |
| Backend  | PHP 8.4, Laravel, Laravel Sanctum                                                                   |
| Frontend | React, TypeScript (strict), Tailwind CSS, React Router, TanStack React Query, Fetch                 |
| Data     | PostgreSQL 18 with pgvector available, Docker                                                       |
| Quality  | PHPUnit, Larastan (level 8), Pint, Vitest, React Testing Library, MSW, Playwright, ESLint, Prettier |
| CI       | GitHub Actions                                                                                      |

## Architecture

One repository, two independent applications:

- `backend/`: REST API following Clean Architecture (domain, application, infrastructure and presentation layers, with dependencies pointing inwards).
- `frontend/`: SPA organised by business capability, with typed API DTOs and repository interfaces.

The browser reaches the backend only through REST and Sanctum endpoints. Laravel owns business rules, persistence, authorisation and external integrations.

Details: [application architecture](docs/ARCHITECTURE.md) and [architecture decision records](docs/adr/README.md).

## AI-assisted development

This project is built with [Claude Code](https://claude.com/claude-code) as a development assistant for planning, implementation and testing. It works under the project rules in [`CLAUDE.md`](CLAUDE.md): it proposes a plan with acceptance criteria before making changes, every feature needs automated tests, and it reports actual check results. Architectural decisions, code review and approval of every change remain the engineering owner's responsibility.

This describes how the project is developed. It is separate from AI product features, which are deferred.

## Getting started

### Prerequisites

- PHP 8.4 with `pdo_pgsql`, Composer 2
- Node.js 26 (development and CI baseline) and npm
- Docker Desktop

### Setup

```sh
# 1. Database (loopback only, port 5432)
cp .env.example .env              # choose a local-only POSTGRES_PASSWORD
docker compose up -d              # creates databases careerhub and careerhub_test

# 2. Backend
cd backend
composer install
cp .env.example .env              # DB_PASSWORD must match POSTGRES_PASSWORD
php artisan key:generate
php artisan migrate
# Set DEMO_USER_NAME, DEMO_USER_EMAIL and DEMO_USER_PASSWORD (12+ characters) in backend/.env, then:
php artisan db:seed --class=DemoUserSeeder   # local/testing environments only
php artisan db:seed --class=DemoProfileSeeder  # optional fictional profile for the demo user
php artisan serve                 # http://127.0.0.1:8000

# 3. Frontend (second terminal)
cd frontend
npm ci
npm run dev                       # http://127.0.0.1:5173, proxies /api and /sanctum to :8000
```

Open `http://127.0.0.1:5173` (not `localhost`): session cookies are host-only, and Sanctum treats only `127.0.0.1:5173` as the first-party SPA. Sign in with the demo account from your git-ignored `backend/.env`. See [ADR 0011](docs/adr/0011-mvp-authentication.md).

## Quality checks

| Area                               | Command (run inside the folder)                                 | Needs PostgreSQL |
| ---------------------------------- | --------------------------------------------------------------- | ---------------- |
| Backend style (Pint)               | `composer lint` (fix: `composer format`)                        | no               |
| Backend static analysis (Larastan) | `composer analyse`                                              | no               |
| Backend tests (PHPUnit)            | `composer test`                                                 | yes              |
| Frontend lint / format             | `npm run lint`, `npm run format:check`                          | no               |
| Frontend type check / build        | `npm run typecheck`, `npm run build`                            | no               |
| Frontend tests (Vitest + MSW)      | `npm test`                                                      | no               |
| E2E, mocked API (Playwright)       | `npx playwright install chromium` once, then `npm run test:e2e` | no               |
| E2E, full stack                    | `npm run test:e2e:integration`                                  | yes              |

The full-stack E2E suite starts its own servers on dedicated ports (Laravel `127.0.0.1:8001`, Vite `127.0.0.1:5174`), resets `careerhub_test` and seeds a demo account with a random per-run password. It never reuses running dev servers, and job search talks to a local Reed stub server, serving mock responses, on `127.0.0.1:8002` instead of the real API. It needs `backend/.env` for `APP_KEY` and database credentials. If `php` is a `.bat` shim (e.g. Laravel Herd on Windows), the launcher finds the real executable; set `PHP_BINARY` to override.

### Test database safety

Tests only ever run against a PostgreSQL database whose name ends in `_test`. `phpunit.xml` forces `APP_ENV=testing` and `DB_DATABASE=careerhub_test`. In the `testing` environment the backend refuses to boot, before any migration or wipe, unless the database name ends in `_test`, `DB_URL` is empty and the config is not cached. If a run reports cached configuration, run `php artisan config:clear`. See [ADR 0005](docs/adr/0005-dedicated-test-database-and-guard.md).

### Continuous integration

GitHub Actions runs three workflows: `backend.yml` (Pint, Larastan, PHPUnit on PostgreSQL), `frontend.yml` (lint, format, type check, Vitest, build, mocked Playwright) and `e2e.yml` (Playwright against Laravel and PostgreSQL). CI uses no secrets and calls no external services.

## Data and third-party services

The repository contains only fictional demo data, seed data and test fixtures. Job search uses the Reed Jobseeker API through the backend only ([ADR 0018](docs/adr/0018-job-search-through-an-external-provider.md)). To use it locally, set your own authorised key as `REED_API_KEY` in `backend/.env`; it is never sent to the browser. Without a key, job search reports that it is unavailable. Check Reed's terms of use before making live requests. Tests and CI never call Reed. CareerHub is independent of Reed and is not an official Reed product.

## Licence

CareerHub's source code is available under the [MIT licence](LICENSE). Third-party dependencies and services keep their own licences and terms; this licence grants no rights to third-party job data or branding.
