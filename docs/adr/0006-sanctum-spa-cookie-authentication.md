# 0006. Sanctum SPA cookie authentication via a same-origin dev proxy

- Status: Accepted. The API client location is superseded by [ADR 0010](0010-frontend-feature-based-architecture.md); all other decisions remain in force. The scope of login, registration and protected endpoints is superseded by [ADR 0011](0011-mvp-authentication.md).
- Date: 2026-12-01

## Context

The first-party SPA needs authenticated API access without storing tokens in browser storage.

## Decision

- `laravel/sanctum` ^4.5 in SPA (stateful cookie) mode: `statefulApi()` middleware, `SANCTUM_STATEFUL_DOMAINS`, `SESSION_DOMAIN`.
- In development Vite proxies `/api` and `/sanctum` to Laravel, so the browser sees one origin and session/XSRF cookies work without cross-site configuration. The target is configurable via `VITE_API_PROXY_TARGET`.
- The frontend `apiRequest` wrapper sends `credentials: 'include'` and `X-Requested-With`, and echoes the `XSRF-TOKEN` cookie as `X-XSRF-TOKEN`.
- CORS is restricted to `CORS_ALLOWED_ORIGINS`, with credentials enabled.
- Login, registration and protected endpoints are implemented in the profile task, not in the scaffold.

## Consequences

- No bearer tokens in browser storage.
- Production must serve the SPA and API from the same site, or this ADR must be revisited.
