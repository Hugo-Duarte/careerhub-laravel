# 0005. Authentication and Security Architecture

- Status: Accepted
- Date: 2026-12-02 (consolidated pre-MVP baseline)
- Consolidates: former ADRs 0006 (2026-12-01, Sanctum SPA cookie authentication), 0011 (2026-12-01, MVP authentication), 0012 (2026-12-02, production configuration guard and private response handling) and 0014 (2026-12-02, login rate-limit reset on success)

## Context

The first-party SPA needs authenticated API access without storing tokens in browser storage. The MVP has a single seeded user; public registration, password recovery, email verification, social login, roles and permissions are out of scope. A security review of the first authentication implementation found no vulnerabilities, but identified gaps that matter once private data and a production deployment exist: production could run with unsafe settings, private responses could be stored by the browser, and the SPA kept sensitive data in its cache.

## Decision

### Sanctum SPA cookie authentication

- `laravel/sanctum` in SPA (stateful cookie) mode: `statefulApi()` middleware, `SANCTUM_STATEFUL_DOMAINS`, `SESSION_DOMAIN`.
- In development Vite proxies `/api` and `/sanctum` to Laravel, so the browser sees one origin and session and XSRF cookies work without cross-site configuration. The target is configurable through `VITE_API_PROXY_TARGET`.
- The shared frontend Fetch client sends `credentials: 'include'` and `X-Requested-With`, and echoes the `XSRF-TOKEN` cookie as `X-XSRF-TOKEN`.
- **CSRF protection is retained:** state-changing requests must be same-origin (`Sec-Fetch-Site`) or carry a valid `X-XSRF-TOKEN`; the SPA always sends the token. CSRF failures return `419`.
- **CORS** is restricted to `CORS_ALLOWED_ORIGINS`, with credentials enabled.
- **Cookies and hosts:** `SESSION_DOMAIN` is `null` (host-only cookies); cookies are HttpOnly with `SameSite=Lax`. Development uses `127.0.0.1` consistently (Laravel `127.0.0.1:8000`, Vite `127.0.0.1:5173` with the same-origin proxy); `SANCTUM_STATEFUL_DOMAINS` and `CORS_ALLOWED_ORIGINS` list the `127.0.0.1` origins only.

### Seeded-account authentication

- Endpoints: `GET /sanctum/csrf-cookie`; `POST /api/auth/login` (email and password, `200` with the user); `POST /api/auth/logout` (`204`, authenticated); `GET /api/user` (`200`, authenticated).
- The account is created by `DemoUserSeeder`, run explicitly and never from `DatabaseSeeder`. It runs only in the `local` and `testing` environments, requires `DEMO_USER_NAME`, `DEMO_USER_EMAIL` and `DEMO_USER_PASSWORD` from the environment (password at least 12 characters), has no default password and is idempotent.
- Invalid credentials return `422` with a single generic message on `email` that does not disclose whether the account exists.
- The user resource exposes only `id`, `name` and `email`.

### Authentication and authorisation boundaries

- `GET /api/health` and `POST /api/auth/login` are the only public application endpoints. Every other endpoint uses `auth:sanctum`; a route-inventory test enforces this against a public allowlist.
- Unauthenticated access returns `401` JSON; API requests are never redirected to a login page.
- Protected operations are scoped to the authenticated user. Ownership is never taken from request input (ADR 0007).
- **Login is reserved for the first-party SPA.** Sanctum only starts a session, and only applies CSRF verification, for requests whose `Origin` or `Referer` matches `SANCTUM_STATEFUL_DOMAINS`. The `EnsureSessionIsAvailable` middleware on `POST /api/auth/login` rejects requests without a session with `403` and a generic JSON message, before the credentials are evaluated. The login rate limiter runs first, so these requests also count towards the limits and receive `429` once exceeded. Without this check:
    - such a request would bypass CSRF verification yet still have its credentials checked, giving scripts an unprotected password-guessing endpoint limited only by the rate limiter;
    - a valid password would return `200` with the user's details without establishing a session, a misleading success that also confirms the credentials to an untrusted client.

    Rejecting before the credentials are evaluated reveals nothing about any account, and the response does not differ by email or password. No token-based or third-party API login is offered.

### Login rate limiting

- Login is limited to **5 attempts per minute per normalised email (trimmed, lower-cased) and IP address**, and **20 attempts per minute per IP address**. Exceeding either returns `429`.
- After a successful login, only the **email-and-IP counter** for that account is cleared. Failed attempts are still counted, and the limit still applies before the credentials are checked.
- The **per-IP counter is never cleared**, so one valid account cannot be used to reset the limit on password spraying across other accounts from the same IP.
- `App\Http\RateLimiting\LoginRateLimit` owns the limiter name, the limits and the key format, so registration and the reset share one definition. The reset depends on Laravel's `ThrottleRequests` storing each named limit under `md5(limiter name . limit key)`; tests that reset and then exhaust the limit fail if that changes.

### Session handling

- The session is **regenerated on successful login**. On logout the session is **invalidated** and the CSRF token regenerated.
- The session lasts 120 minutes and is not cleared when the browser closes, so authentication survives a page refresh. Remember-me is not provided.

### Private response caching

- All backend responses carry `Cache-Control: no-store, private`. `PreventResponseCaching` is global middleware rather than part of the `api` group, because Laravel sorts priority route middleware such as `auth` and `throttle` ahead of group middleware, so their `401` and `429` responses would otherwise miss the header. This is acceptable because the backend is API-only.

### Frontend session data and cache isolation

- The SPA drops the login mutation as soon as the form unmounts (`gcTime: 0`) and clears the password field after a failed attempt.
- A shared `clearSessionData()` removes cached queries and settled mutations on logout, on any `401` and before applying a new login. Results of mutations that complete after the session changed are discarded.
- SPA route guards keep private pages, including the home page, behind sign-in; the backend remains the authority on access.
- Private data cached in the SPA is kept under query keys outside the `auth` namespace, so that `clearSessionData()` removes it.

### Production configuration guard

- `App\Infrastructure\Configuration\ProductionConfigurationGuard` runs in `AppServiceProvider::register()`. Only in the `production` environment, it refuses to boot unless `app.debug` is `false`, `session.secure` and `session.http_only` are `true`, and `app.url` starts with `https://`.
- The guard reads Laravel's resolved configuration, never `env()` directly, so it also works with cached configuration.
- The guard **fails safely**: its message names only the settings and requirements, never configured values. Before failing, the provider forces `app.debug` off and rethrows a fresh exception, so neither a debug page nor a stack trace's call arguments reveal configuration.
- In production, `DB::prohibitDestructiveCommands()` blocks destructive database commands.

### Credentials and external providers

- No credentials are committed. Local credentials live in the git-ignored `backend/.env`; the full-stack test suite generates a random demo password per run.
- External provider credentials stay server-side and are never sent to the browser. Provider access is defined in ADR 0008.

## Rationale

- Cookie-based Sanctum SPA authentication avoids bearer tokens in browser storage.
- Rejecting non-SPA login requests closes a credential-checking path that would otherwise sit outside CSRF protection.
- Resetting only the per-account counter after success stops legitimate users (for example, signing in on several devices, or the full-stack test suite signing in from each test) being locked out, without weakening protection against password spraying.
- The production guard and global no-store policy close the gaps found in the security review before private data and a production deployment exist.

## Alternatives considered

- **Bearer tokens in browser storage:** not used.
- **Token-based or third-party API login:** not offered in the MVP.

## Consequences and trade-offs

- Production must serve the SPA and API from the same site, or this decision must be revisited.
- Requests from non-stateful origins cannot establish a session. Tools such as `curl` must send a first-party `Origin` and a valid CSRF token to log in.
- Opening the SPA at `localhost:5173` instead of `127.0.0.1:5173` is not supported in development.
- Laravel skips CSRF verification under PHPUnit, so CSRF enforcement is verified by the full-stack Playwright suite. The full-stack backend uses persistent (database) session and cache stores so that sessions and rate limits survive between requests.
- A misconfigured production deployment fails at boot with an actionable message. Deployment must provide the production configuration before `composer install`, because its `package:discover` script boots the application (or install with `--no-scripts` and run `php artisan package:discover` afterwards).
- New API endpoints are covered by the no-store policy automatically.
- **Outstanding production deployment requirements:** an `https` application URL does not enforce HTTPS connections. HTTPS redirection, HSTS, trusted proxy configuration, production origins (`SANCTUM_STATEFUL_DOMAINS`, `CORS_ALLOWED_ORIGINS`, `SESSION_DOMAIN`) and the cookie `SameSite` policy must be configured and approved as part of deployment.
