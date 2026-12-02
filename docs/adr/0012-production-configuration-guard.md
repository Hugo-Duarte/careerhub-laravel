# 0012. Production configuration guard and private response handling

- Status: Accepted
- Date: 2026-12-02

## Context

A security review of the MVP authentication (ADR 0011) found no vulnerabilities, but identified gaps that would matter once private data and a production deployment exist:

- Nothing prevents a production deployment from running with debug mode enabled, a session cookie that is not `Secure` (`SESSION_SECURE_COOKIE` defaults to unset) or an `http` application URL.
- API responses carried Symfony's default `Cache-Control: no-cache, private`, which still allows browsers to store private responses on disk and in the back/forward cache.
- The SPA kept the login password in React Query's mutation cache after sign-in, and did not clear cached private data when the session expired.

## Decision

1. `App\Infrastructure\Configuration\ProductionConfigurationGuard` runs in `AppServiceProvider::register()`, next to the test database guard (ADR 0005). Only in the `production` environment, it refuses to boot unless:
    - `app.debug` is `false`;
    - `session.secure` and `session.http_only` are `true`;
    - `app.url` starts with `https://`.
2. The guard reads Laravel's resolved configuration, never `env()` directly, so it also works with cached configuration.
3. The guard fails safely. Its message names only the settings and requirements, never configured values. Before failing, the provider forces `app.debug` off and rethrows a fresh exception, so neither a debug page nor a stack trace's call arguments reveal configuration.
4. All backend responses carry `Cache-Control: no-store, private`. `PreventResponseCaching` is global middleware rather than part of the `api` group, because Laravel sorts priority route middleware such as `auth` and `throttle` ahead of group middleware, so their 401 and 429 responses would otherwise miss the header. This is acceptable because the backend is API-only.
5. The SPA drops the login mutation as soon as the form unmounts (`gcTime: 0`) and clears the password field after a failed attempt. A shared `clearSessionData()` removes cached queries and settled mutations on logout, on any 401 and before applying a new login.

## Consequences

- A misconfigured production deployment fails at boot with an actionable message instead of serving with unsafe settings. Local and testing environments are unaffected.
- Unit tests cover valid and invalid configurations. A feature test boots `artisan` in a production subprocess and asserts that the failure output contains no configured values.
- New API endpoints are covered by the no-store policy automatically. Future features that cache private data in the SPA must keep it under query keys outside the `auth` namespace so that `clearSessionData()` removes them.
- **Not covered:** an `https` application URL does not enforce HTTPS connections. HTTPS redirection, HSTS, trusted proxy configuration, production origins (`SANCTUM_STATEFUL_DOMAINS`, `CORS_ALLOWED_ORIGINS`, `SESSION_DOMAIN`) and the cookie `SameSite` policy must be configured and approved as part of deployment.
