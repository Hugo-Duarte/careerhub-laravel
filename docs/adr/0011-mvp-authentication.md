# 0011. MVP authentication

- Status: Accepted; amended by [ADR 0014](0014-login-rate-limit-reset-on-success.md) (login rate-limit reset), [ADR 0015](0015-contract-and-implementation-naming.md) (contract names) and [ADR 0017](0017-class-naming-conventions.md) (DTO names)
- Date: 2026-12-01
- Related: ADR 0003, ADR 0005, ADR 0006, ADR 0010

## Context

The MVP needs a single-user login for the React SPA using the Sanctum SPA cookie authentication chosen in ADR 0006. Public registration, password recovery, email verification, social login, roles and permissions are out of scope. Several API conventions (error status codes, response envelopes) are settled here because authentication is the first feature to need them.

## Decision

- Endpoints:
    - `GET /sanctum/csrf-cookie` (Sanctum): issues the `XSRF-TOKEN` cookie.
    - `POST /api/auth/login`: email and password; `200` with the authenticated user.
    - `POST /api/auth/logout`: `204`; requires authentication.
    - `GET /api/user`: `200` with the authenticated user; requires authentication.
    - `GET /api/health` remains public. All other private endpoints use `auth:sanctum`; a route-inventory test enforces this against a public allowlist.
- Status codes:
    - Invalid credentials return `422` with a single generic message on `email` that does not disclose whether the account exists.
    - Unauthenticated access to protected endpoints returns `401` JSON; API requests are never redirected to a login page.
    - Too many login attempts return `429`; CSRF failures return `419`.
    - Login requests that are not first-party SPA requests return `403` (see "Non-SPA login requests").
- Response format: resource responses keep Laravel's default `data` envelope (e.g. `{"data": {"id": 1, "name": "…", "email": "…"}}`); errors use Laravel's standard JSON error responses (`message`, plus `errors` for validation). The user resource exposes only `id`, `name` and `email`.
- Session handling: the session is regenerated on successful login; on logout the session is invalidated and the CSRF token regenerated. The session lasts 120 minutes and is not cleared when the browser closes, so authentication survives a page refresh. Remember-me is not provided.
- Cookies and hosts: `SESSION_DOMAIN` is `null` (host-only cookies), cookies are HttpOnly with `SameSite=Lax`. Development uses `127.0.0.1` consistently (Laravel `127.0.0.1:8000`, Vite `127.0.0.1:5173` with the same-origin proxy); `SANCTUM_STATEFUL_DOMAINS` and `CORS_ALLOWED_ORIGINS` list the `127.0.0.1` origins only.
- CSRF protection is retained: state-changing requests must be same-origin (`Sec-Fetch-Site`) or carry a valid `X-XSRF-TOKEN`; the SPA always sends the token.
- Rate limiting: login is limited to 5 attempts per minute per normalised email (trimmed, lower-cased) and IP address, and 20 attempts per minute per IP address.
- Non-SPA login requests: Sanctum only starts a session, and only applies CSRF verification, for requests whose `Origin` or `Referer` matches `SANCTUM_STATEFUL_DOMAINS`. The `EnsureSessionIsAvailable` middleware on `POST /api/auth/login` rejects requests without a session with `403` and a generic JSON message, before the credentials are evaluated. The login rate limiter runs first (Laravel's middleware priority), so these requests also count towards the per-email/IP and per-IP limits and receive `429` once exceeded. Security rationale:
    - Without it, such a request would bypass CSRF verification (which is part of the stateful pipeline) yet still have its credentials checked, giving scripts an unprotected password-guessing endpoint limited only by the rate limiter.
    - A valid password would return `200` with the user's details without establishing any session, a misleading success that also confirms the credentials to an untrusted client.
    - Rejecting before the credentials are evaluated reveals nothing about any account, and the response does not differ by email or password.
    - Login is reserved for the first-party SPA; no token-based or third-party API login is offered in the MVP.
- Architecture:
    - Application: an `Authenticator` contract, `LoginCredentials` and `AuthenticatedUser` DTOs, and a single `AuthenticationUseCase` with `logIn`, `logOut` and `currentUser` operations.
    - Infrastructure: a session-guard-based `Authenticator` implementation; the Eloquent `User` model moves from `app/Models` to `app/Infrastructure/Persistence/Users/Models` with a mapper to the application DTO. No user repository is introduced until profile features require one.
    - Presentation: invokable controllers, a `LoginRequest` Form Request and an API Resource.
    - Frontend: a `features/auth` slice (repository contract and HTTP implementation, DTOs, React Query hooks, login page and route guards) per ADR 0010; the shared API client moves to `src/shared/api/`. The home page is protected.
- Demo user: a dedicated `DemoUserSeeder`, run explicitly (`php artisan db:seed --class=DemoUserSeeder`) and never from `DatabaseSeeder`. It runs only in the `local` and `testing` environments, requires `DEMO_USER_NAME`, `DEMO_USER_EMAIL` and `DEMO_USER_PASSWORD` from the environment (password at least 12 characters), has no default password and is idempotent. The skeleton's default seeded user is removed.

## Consequences

- No credentials are committed: local credentials live in the git-ignored `backend/.env`, and the end-to-end suite generates a random password at runtime.
- Laravel skips CSRF verification under PHPUnit, so CSRF enforcement is verified by the genuine Playwright suite.
- The full-stack test backend must use persistent session and cache stores (database) so that sessions and rate limits survive between requests.
- Requests from non-stateful origins cannot establish a session; login rejects them with `403` before any credential check. Tools such as `curl` must send a first-party `Origin` and a valid CSRF token to log in.
- Opening the SPA at `localhost:5173` instead of `127.0.0.1:5173` is not supported in development.
