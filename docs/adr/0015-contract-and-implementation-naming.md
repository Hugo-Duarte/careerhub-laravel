# 0015. Contract and implementation naming

- Status: Accepted
- Date: 2026-12-02
- Amends: ADR 0003 (example names), ADR 0011 (`Authenticator` contract name)

## Context

Contracts and their implementations were named inconsistently: `DatabaseHealthProbe` / `ConnectionDatabaseHealthProbe`, `Authenticator` / `SessionAuthenticator`, `AuthRepository` / `HttpAuthRepository`. The owner approved a single convention, which was first recorded only in `ARCHITECTURE.md`; an ADR is required to amend accepted decisions (ADR 0001).

## Decision

- A contract (PHP interface or TypeScript repository interface) takes the suffix `Contract`, e.g. `ProfessionalProfileRepositoryContract`.
- Its production implementation takes the plain name without a technology prefix, e.g. `ProfessionalProfileRepository implements ProfessionalProfileRepositoryContract`. The namespace or folder shows the technology.
- Test doubles keep a descriptive prefix (`InMemory…`, `Fake…`).
- The convention applies to the backend and the frontend.

## Consequences

- Existing contracts were renamed accordingly: `AuthenticatorContract` / `Authenticator`, `DatabaseHealthProbeContract` / `DatabaseHealthProbe`, `AuthRepositoryContract` / `AuthRepository`.
- The convention is a coding convention checked in review, not by an automated test.
