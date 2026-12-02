# 0014. Reset the per-email login limit after a successful sign-in

- Status: Accepted
- Date: 2026-12-02
- Amends: ADR 0011 (rate limiting)

## Context

ADR 0011 limits login to 5 attempts per minute per normalised email and IP, and 20 per minute per IP. The `throttle:login` middleware counts every attempt, including successful ones. A user who signs in several times within a minute (for example on several devices, or in the full-stack test suite, which signs the demo user in from each test) is locked out without any failed attempt.

## Decision

1. After a successful login, `LoginController` clears the email-and-IP counter for that account. Failed attempts are still counted, and the limit still applies before the credentials are checked.
2. The per-IP counter is never cleared, so one valid account cannot be used to reset the limit on password spraying across other accounts from the same IP.
3. `App\Http\RateLimiting\LoginRateLimit` owns the limiter name, the limits and the key format, so registration (`AppServiceProvider`) and the reset share one definition. The reset depends on `ThrottleRequests` storing each named limit under `md5(limiter name . limit key)`; tests that reset and then exhaust the limit fail if that changes.

## Consequences

- An attacker who knows the password gains nothing new; one who doesn't still gets at most 5 attempts per minute per email and IP.
- A legitimate user's earlier typing mistakes stop counting once they sign in.
