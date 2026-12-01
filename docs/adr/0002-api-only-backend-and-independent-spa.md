# 0002. API-only Laravel backend and independent React SPA

- Status: Accepted
- Date: 2026-12-01

## Context

The repository holds a Laravel backend and a React frontend; the frontend must consume data exclusively through REST endpoints.

## Decision

- `backend/` is a Laravel 13 application that serves JSON only. The skeleton's Blade welcome page, `/` web route, `/up` HTML health route, Vite/npm tooling and Laravel Boost agent files (`CLAUDE.md`, `AGENTS.md`) were removed. Livewire, Inertia and Blade-based UI are not used.
- `frontend/` is an independent React + TypeScript application built with Vite that calls the backend only through `/api/*`.
- The local disk's signed file-serving routes (`/storage/{path}`) are disabled (`'serve' => false`) because the API has no file features.
- `GET /api/health` reports API and database availability: `200 {"status":"ok","database":"ok"}` or `503 {"status":"degraded","database":"unavailable"}`, without exposing error details.

## Consequences

- Backend and frontend are built and tested independently.
- TypeScript API types mirror backend responses and must be kept in sync manually.
