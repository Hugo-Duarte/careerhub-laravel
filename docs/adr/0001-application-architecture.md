# 0001. Application Architecture

- Status: Accepted
- Date: 2026-12-02 (consolidated pre-MVP baseline)
- Consolidates: former ADR 0002 (2026-12-01)

## Context

CareerHub is a personal job-search assistant with a Laravel backend and a React frontend in one repository. The browser needs application data, while business rules, persistence, authorisation and external provider access must stay under server control.

## Decision

- CareerHub is a **modular monolith**: one Laravel application, organised internally by layer and business capability, with no separate services.
- **Monorepo** with two independent applications:
    - `backend/`: a Laravel application that serves JSON only. The skeleton's Blade welcome page, `/` web route, `/up` HTML health route, Vite/npm tooling and Laravel Boost agent files were removed. Livewire, Inertia and Blade-based application UI are not used.
    - `frontend/`: an independent React + TypeScript single-page application built with Vite.
- The frontend reaches backend functionality **only through REST endpoints under `/api/*`** and the Sanctum endpoints that authentication requires (ADR 0005).
- The **backend owns authoritative business rules**, persistence, authorisation and external integrations. The frontend does not duplicate authoritative rules and never calls external providers (ADR 0003, ADR 0008).
- The local disk's signed file-serving routes (`/storage/{path}`) are disabled (`'serve' => false`) because the API has no file features.
- `GET /api/health` reports API and database availability without exposing error details.
- No separate AI service, microservices, scheduled jobs or automated applications.

## Rationale

- A single backend keeps business rules, data access and provider credentials in one trusted place, which a single-user MVP needs without the operational cost of distributed services.
- An API-only backend and an independent SPA keep the two applications separately buildable and testable, and make the REST API the explicit contract between them.

## Consequences and trade-offs

- Backend and frontend are built, tested and run independently, each with its own dependencies.
- TypeScript API DTOs mirror backend responses and must be kept in sync manually (ADR 0003).
- Authentication depends on the SPA and API being served from the same site (ADR 0005).
- Splitting out services later would require new decisions; nothing in the current design depends on it.
