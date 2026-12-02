# 0019. Laravel-first Clean Architecture

- Status: Accepted
- Date: 2026-12-02
- Amends: ADR 0003 (framework independence of the domain), ADR 0016 (scope of the automated boundary checks)

## Context

ADR 0003 made the domain framework-independent, and the backend architecture test banned every Laravel class there. CareerHub is deliberately a Laravel application: framework independence is not a project requirement, and keeping Laravel out of the inner layers led to hand-written replacements for functionality Laravel already provides. At the same time, the test did not prevent the inner layers from taking on persistence or HTTP responsibilities, which is what the layering is meant to protect.

## Decision

- Laravel functionality is permitted in every backend layer, including Domain and Application: helpers, collections, `Str`, `Arr`, Carbon, support classes and attributes. Established Laravel functionality is preferred over custom implementations, and no abstraction is introduced only to hide Laravel.
- Layers are defined by responsibility, not by framework use:

    | Layer          | Responsibility                                                        |
    | -------------- | --------------------------------------------------------------------- |
    | Domain         | Business rules, entities, value objects and invariants                |
    | Application    | Use cases, orchestration, DTOs and contracts                          |
    | Infrastructure | Persistence, external integrations and infrastructure implementations |
    | Presentation   | HTTP requests, controllers, middleware and API responses              |

- Framework availability never moves a responsibility between layers. Eloquent models, database queries and outbound HTTP requests stay in Infrastructure; HTTP requests, routing and responses stay in Presentation.
- Source-code dependencies still point inwards, and contracts are still bound to implementations in service providers (ADR 0003).
- The backend architecture test enforces dependency direction and these responsibilities: Domain and Application may not reference outer layers or Laravel's database, HTTP and routing components. It does not restrict Laravel's global helper functions.
- Domain and use case tests stay plain PHPUnit tests where they need no application container; code that uses facades or container-backed helpers (`now()`, `config()`, `__()`) is tested with the Laravel `TestCase`.

## Consequences

- Custom code that duplicates Laravel functionality can be replaced, reducing the amount of code to maintain.
- The domain now depends on Laravel's support library, so Laravel major upgrades also affect domain code.
- Replacing Laravel is no longer a design goal; swapping persistence or external providers remains possible through application contracts.
