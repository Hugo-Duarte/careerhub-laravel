# 0010. Proportionate Abstractions

- Status: Accepted
- Date: 2026-12-04
- Amends: ADR 0002 ("Decision": how controllers reach the Application layer) and ADR 0003 ("Organisation by business capability": how the frontend reaches the API)

## Context

The layer boundaries, domain invariants, contracts and security safeguards of ADRs 0002 and 0003 remain sound. Some abstractions built under them add indirection without adding behaviour:

- backend use cases that only forward a single read to a contract;
- the same current-user resolution repeated in every protected controller;
- HTTP translation of expected application exceptions split between central rendering and individual controllers;
- frontend repository contracts and React contexts, each with one implementation and no test that substitutes another. Frontend tests substitute the API at the HTTP boundary with MSW.

## Decision

An abstraction is introduced when it enforces a boundary, enables a substitution that is actually used, or holds shared behaviour.

### Backend (amends ADR 0002)

- Use cases hold business rules, orchestration, transactions and concurrency decisions, and remain the only place for them. A controller may call an application contract directly only for a simple operation: one call, with no business rule or orchestration, whose ownership scoping is part of the contract method.
- Protected controllers resolve the authenticated user through one helper on the base controller, using Laravel's authenticated request. It reads the user from the stateful session guard that `auth:sanctum` authenticates SPA requests against (ADR 0005), so session regeneration, invalidation, CSRF and rate limiting are unchanged. The helper fails closed. Presentation does not reference Infrastructure.
- Expected application exceptions are mapped to HTTP responses centrally, with fixed client-facing messages and no internal details. Reporting is suppressed only for the exceptions explicitly listed as expected; all other failures are reported as before.

### Frontend (amends ADR 0003)

- Each feature reaches the API through a typed feature API module that calls the shared HTTP client and validates responses at runtime. It replaces the repository contract, implementation and React context.
- Dependency flow: page or component → hook → use case (only for a genuinely complex workflow) → feature API module → shared HTTP client → Laravel API.
- ESLint enforces that pages and components do not import feature API modules, only feature API modules import `apiRequest`, and only the shared client calls `fetch`. Error types, DTOs and shared utilities remain importable.

## Rationale

- Classes that only forward a call, and substitution seams that nothing uses, add files that every change must touch without protecting anything.
- Backend contracts remain because use cases depend on them and their fakes drive the unit tests; frontend substitution already happens at the HTTP boundary.
- One central mapping keeps HTTP responses for application exceptions consistent and controllers within their ADR 0002 role.

## Alternatives considered

- **Keep forwarding use cases for uniformity:** rejected; uniformity alone does not justify a class without behaviour.
- **Inject the authenticator into each controller to read the current user:** rejected; it repeats a line per controller and adds nothing over the authenticated request.
- **Keep frontend repository contracts for future data sources:** rejected as speculative; a contract can be reintroduced when a second implementation exists.

## Consequences and trade-offs

- Fewer files and tests that only exercised forwarding. Feature tests continue to assert the HTTP behaviour.
- Whether a direct contract call stays "simple" is checked in review; the architecture test cannot detect it.
- The HTTP status of an application exception is defined in one place rather than beside each controller.
- Frontend hooks depend on concrete API modules and remain tested through MSW.
