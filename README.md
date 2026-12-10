# CareerHub

A personal job-search assistant: a Laravel REST API and an independent React single-page application.

> **Status:** MVP in progress. Authentication, professional profiles, job search through the Reed API, saved jobs, suitability assessment and application tracking are complete; UI refinement and release are next. AI features follow in phase 2.

## Features

**Implemented:**

- Laravel REST API and independent React SPA
- Sanctum SPA cookie authentication for a seeded demo account: protected routes, CSRF protection, login rate limiting and no public registration
- Professional profile and job preferences: headline, skills, employment history and preferences, created and edited in the SPA
- Job search through the Reed API, called only by the backend, with keyword, location, distance, salary, contract type and working hours filters
- Paginated search results (25 per page) and detailed job listings with plain-text descriptions and a link to the original listing
- Saved jobs: save a job from search results as a read-only snapshot fetched by the backend, or enter a job found elsewhere by hand and edit it later
- Deterministic suitability of saved jobs: pass, fail or unknown for each configured job preference, with the reason and evidence, calculated on request and never as a weighted score
- Application tracking: one application per saved job with status, application date, follow-up date and notes, listed on an Applications page with a status filter and protected against conflicting edits
- Provider-independent integration: the application layer depends on a job provider contract, and Reed is one adapter behind it
- Architectural governance through [architecture decision records](docs/adr/README.md), with automated dependency boundary checks: backend architecture tests for the layers and ESLint import rules in the SPA
- PostgreSQL 18 in Docker, with an isolated and guarded test database
- Automated tests (PHPUnit, Vitest, Playwright) and GitHub Actions CI

**Remaining MVP:**

- UI/UX refinement
- Final verification and release

**Phase 2: AI engineering:**

- LLM integration and structured outputs
- Embeddings and semantic search
- Retrieval-augmented generation (RAG)
- AI agents and tool calling
- AI evaluation, security and observability

No AI-powered product features exist yet.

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

- `backend/`: Laravel REST API following Clean Architecture (domain, application, infrastructure and presentation layers, with dependencies pointing inwards). Laravel is used throughout; the layers are separated by responsibility ([ADR 0002](docs/adr/0002-laravel-first-backend-architecture.md)).
- `frontend/`: SPA organised by business capability. Pages and components use React Query hooks, which call a typed API module per feature through a shared Fetch client.

Abstractions are kept proportionate to the work they do ([ADR 0010](docs/adr/0010-proportionate-abstractions.md)).

The browser reaches the backend only through REST and Sanctum endpoints. Laravel owns business rules, persistence, authorisation and external integrations.

Details: [application architecture](docs/ARCHITECTURE.md) and [architecture decision records](docs/adr/README.md).

## AI-assisted development

This project is built with [Claude Code](https://claude.com/claude-code) as a development assistant for planning, implementation and testing. It works under the project rules in [`CLAUDE.md`](CLAUDE.md): it proposes a plan with acceptance criteria before making changes, every feature needs automated tests, and it reports actual check results. Architectural decisions, code review and approval of every change remain the engineering owner's responsibility.

This describes how the project is developed. It is separate from AI product features, which are planned for phase 2.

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
# Optional, for job search: set your own Reed API key as REED_API_KEY in backend/.env
php artisan serve                 # http://127.0.0.1:8000

# 3. Frontend (second terminal)
cd frontend
npm ci
npm run dev                       # http://127.0.0.1:5173, proxies /api and /sanctum to :8000
```

Open `http://127.0.0.1:5173` (not `localhost`): session cookies are host-only, and Sanctum treats only `127.0.0.1:5173` as the first-party SPA. Sign in with the demo account from your git-ignored `backend/.env`. See [ADR 0005](docs/adr/0005-authentication-and-security-architecture.md).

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

Tests only ever run against a PostgreSQL database whose name ends in `_test`. `phpunit.xml` forces `APP_ENV=testing` and `DB_DATABASE=careerhub_test`. In the `testing` environment the backend refuses to boot, before any migration or wipe, unless the database name ends in `_test`, `DB_URL` is empty and the config is not cached. If a run reports cached configuration, run `php artisan config:clear`. See [ADR 0006](docs/adr/0006-testing-and-continuous-integration.md).

### Continuous integration

GitHub Actions runs three workflows: `backend.yml` (Pint, Larastan, PHPUnit on PostgreSQL), `frontend.yml` (lint, format, type check, Vitest, build, mocked Playwright) and `e2e.yml` (Playwright against Laravel and PostgreSQL). CI uses no secrets and calls no external services.

## Data and third-party services

The repository contains only fictional data: test fixtures, mock responses for external services, demo data and seed data. These terms are defined in the [application architecture](docs/ARCHITECTURE.md#test-and-demo-data); none of the data is real personal information or a real provider response. Job search uses the Reed Jobseeker API through the backend only ([ADR 0008](docs/adr/0008-external-job-provider-integration.md)). To use it locally, set your own authorised key as `REED_API_KEY` in `backend/.env`; it is never sent to the browser. Without a key, job search reports that it is unavailable. Check Reed's terms of use before making live requests. Tests and CI never call Reed. CareerHub is independent of Reed and is not an official Reed product.

## Licence

CareerHub's source code is available under the [MIT licence](LICENSE). Third-party dependencies and services keep their own licences and terms; this licence grants no rights to third-party job data or branding.
