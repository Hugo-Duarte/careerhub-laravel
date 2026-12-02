# 0003. Clean Architecture layering in the backend

- Status: Accepted; amended by [ADR 0015](0015-contract-and-implementation-naming.md) (contract and implementation names), [ADR 0017](0017-class-naming-conventions.md) (use case names) and [ADR 0019](0019-laravel-first-clean-architecture.md) (framework use in every layer and boundary enforcement)
- Date: 2026-12-01

## Context

The backend must stay testable and keep the framework, persistence and external providers (Reed, a future AI provider) out of business rules.

## Decision

- `app/Domain`: framework-independent entities, value objects, enums and rules.
- `app/Application`: use cases, DTOs and contracts, e.g. `Application\Health\CheckSystemHealth` depending on the `DatabaseHealthProbe` contract.
- `app/Infrastructure`: contract implementations (Eloquent persistence and mapping, external API adapters), e.g. `Infrastructure\Persistence\ConnectionDatabaseHealthProbe`.
- `app/Http`: presentation. Invokable controllers, Form Requests and API Resources; controllers validate, invoke a use case and return a response.
- Contracts are bound to implementations in service providers (the composition root).

## Consequences

- Use cases are unit-tested with simple fakes; infrastructure is covered by feature/integration tests.
- The skeleton's `app/Models/User.php` still sits outside Infrastructure. Approved: move it into Infrastructure as part of the authentication implementation.
