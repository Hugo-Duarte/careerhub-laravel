# 0002. Laravel-First Backend Architecture

- Status: Accepted; amended by [0010](0010-proportionate-abstractions.md) ("Decision": direct contract calls for simple operations, current-user resolution and central exception mapping)
- Date: 2026-12-02 (consolidated pre-MVP baseline)
- Consolidates: former ADRs 0003 (2026-12-01, Clean Architecture layering) and 0019 (2026-12-02, Laravel-first Clean Architecture)

## Context

The backend must stay testable and keep persistence and external providers (Reed, a future AI provider) out of business rules. CareerHub is deliberately a Laravel application: framework independence is not a project requirement, and keeping Laravel out of the inner layers led to hand-written replacements for functionality Laravel already provides.

## Decision

- The backend follows **Clean Architecture, Laravel-first**. Laravel functionality is permitted in every layer, including Domain and Application: helpers, collections, `Str`, `Arr`, Carbon, support classes and attributes. Established Laravel functionality is preferred over custom implementations, and no abstraction is introduced only to hide Laravel.
- Layers are defined by **responsibility, not by framework use**:

    | Layer          | Location             | Responsibility                                                                             |
    | -------------- | -------------------- | ------------------------------------------------------------------------------------------ |
    | Domain         | `app/Domain`         | Entities, value objects, enums, invariants and business rules                              |
    | Application    | `app/Application`    | Use cases, orchestration, DTOs and contracts                                               |
    | Infrastructure | `app/Infrastructure` | Contract implementations: repositories, Eloquent models and mappers, external API adapters |
    | Presentation   | `app/Http`, `routes` | Invokable controllers, Form Requests, middleware and API Resources                         |

- Framework availability never moves a responsibility between layers. Eloquent models, database queries and outbound HTTP requests stay in Infrastructure; HTTP requests, routing and responses stay in Presentation.
- **Source-code dependencies point inwards**: Presentation → Application → Domain. Infrastructure implements contracts defined in Application (**dependency inversion**); runtime calls reach it only through those contracts.
- Use cases depend on domain objects, DTOs and application **contracts**, never on concrete infrastructure. Persistence goes through explicit **repository contracts** that express application needs, not generic CRUD abstractions.
- Controllers validate input through Form Requests, build an input DTO, invoke a use case and return an API Resource. They contain no business or persistence logic. _Amended by [ADR 0010](0010-proportionate-abstractions.md#backend-amends-adr-0002): for a simple operation without business rules or orchestration, a controller may call an application contract directly._
- **Laravel service providers are the composition root**: they bind contracts to implementations, and Laravel's container injects them.
- **Boundary enforcement:** a backend architecture test checks that Domain and Application reference no outer layer and none of Laravel's database, HTTP or routing components, and that Presentation and Infrastructure do not reference each other. It does not restrict Laravel's global helper functions.

## Rationale

- Responsibility boundaries, not framework boundaries, are what keep business rules testable and persistence and providers replaceable.
- Using Laravel where it already solves a problem reduces custom code without moving persistence or HTTP concerns into the inner layers.

## Alternatives considered

- **Framework-independent domain** (the original layering decision): the domain banned every Laravel class. Rejected in the Laravel-first revision because it required hand-written replacements for Laravel functionality while not preventing the inner layers from taking on persistence or HTTP responsibilities.

## Consequences and trade-offs

- Use cases are unit-tested with simple fakes of their contracts; infrastructure is covered by feature and PostgreSQL integration tests. Domain and use case tests stay plain PHPUnit tests where they need no application container; code that uses facades or container-backed helpers (`now()`, `config()`, `__()`) is tested with the Laravel `TestCase`.
- The domain depends on Laravel's support library, so Laravel major upgrades also affect domain code. Replacing Laravel is not a design goal; swapping persistence or external providers remains possible through application contracts.
- The architecture test checks namespace references only. It cannot detect every misplaced responsibility, such as business rules written in a controller; human review covers what it cannot.
