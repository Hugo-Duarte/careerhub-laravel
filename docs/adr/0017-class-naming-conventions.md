# 0017. Class naming conventions

- Status: Accepted
- Date: 2026-12-02
- Amends: ADR 0003 (example use case name), ADR 0011 (application DTO names)

## Context

Role suffixes were applied inconsistently: some use cases, DTOs, exceptions and the user model carried no suffix (`CreateProfessionalProfile`, `SkillData`, `InvalidCredentials`, `User`), while contracts, repositories, controllers and mappers did. ADR 0003 and ADR 0011 name some of these classes.

## Decision

- Class names state their role with a suffix: `UseCase`, `Contract` (ADR 0015), `Repository`, `Dto` (PHP and TypeScript), `Model` (Eloquent), `Controller`, `Mapper` and `Exception`. React hooks use the `use` prefix.
- Domain entities, value objects and enums keep descriptive business names without technical suffixes.
- The full convention table lives in `docs/ARCHITECTURE.md` section 3 and is checked in review, not by automated tests.
- Existing classes are renamed accordingly, e.g. `CheckSystemHealthUseCase`, `LoginCredentialsDto`, `AuthenticatedUserDto`, `UserModel`.

## Consequences

- `ProfessionalProfileAssembler` keeps its name: it constructs a domain aggregate rather than orchestrating a workflow.
- Application DTO directories are named `Dtos`, matching the suffix.
