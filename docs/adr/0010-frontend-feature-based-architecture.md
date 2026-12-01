# 0010. Frontend feature-based architecture

- Status: Accepted
- Date: 2026-12-01
- Supersedes (in part): ADR 0007 (frontend directory conventions only) and ADR 0006 (API client location only). All other decisions in ADR 0006 and ADR 0007 remain in force.
- Related: ADR 0002, ADR 0008; `docs/ARCHITECTURE.md` section 4

## Context

ADR 0007 fixed the frontend stack (React, strict TypeScript, Vite, Tailwind CSS, React Router, TanStack Query, a native Fetch client) but described code organisation only as "API communication lives in `src/api/`, separate from presentation components". As features are added (profiles, Reed search, vacancies, suitability, application tracking), the frontend needs agreed conventions for organising code, separating responsibilities and keeping TypeScript types aligned with the Laravel API. The engineering owner has agreed these conventions in `CLAUDE.md` and `ARCHITECTURE.md`; this ADR records them.

## Decision

### Organisation by business capability

```text
frontend/src/
├── app/                  # Router, providers and dependency composition
├── features/
│   └── <capability>/     # e.g. vacancies
│       ├── pages/
│       ├── components/
│       ├── hooks/
│       ├── contracts/
│       ├── repositories/
│       ├── dtos/
│       ├── useCases/     # Only when justified
│       ├── models/       # Only when justified
│       └── mappers/      # Only when justified
└── shared/
    ├── api/              # Shared Fetch client and HTTP errors
    └── components/
```

The tree is an intended convention: directories are created when a feature needs them, not in advance. The target location for the shared HTTP client is `src/shared/api/`.

### Incremental adoption

The architecture is adopted incrementally as relevant features are implemented. The existing scaffold code (`src/api/`, `src/components/`, `src/pages/`) is not refactored solely to match the new structure; it moves into the new layout only when a feature legitimately changes it.

### Responsibilities

| Element                    | Responsibility                                                                                                                                      |
| -------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------- |
| Pages and components       | Render data and capture interaction; never make HTTP calls directly.                                                                                |
| Hooks                      | Connect the React lifecycle and TanStack Query to application behaviour. Server state uses dedicated React Query hooks; local UI state stays local. |
| Use cases                  | Coordinate meaningful multi-step workflows. Pure pass-through wrappers are not created.                                                             |
| Repository contracts       | Explicit TypeScript interfaces describing data-access behaviour.                                                                                    |
| Repository implementations | Call API endpoints through the shared Fetch client and map data when required.                                                                      |
| DTOs                       | Typed request and response shapes matching the public backend API.                                                                                  |
| Models and mappers         | Optional frontend-specific representations, only where the representation genuinely differs from the DTO.                                           |

Dependency flow: component → hook → use case (if needed) → repository contract → repository implementation → shared HTTP client → Laravel API. Implementations are composed at an appropriate boundary (for example in `app/`); no dependency-injection framework is introduced.

### API data contracts

- The public REST API contract (Laravel validation rules and API Resources), not internal PHP DTOs, is the source of truth for frontend DTOs. TypeScript DTOs match field names, types, nullability and response envelopes, and are updated when endpoints change.
- Repository contracts are interfaces; DTOs are interfaces or type aliases as appropriate.
- An API DTO is used directly when it meets the UI's needs. Separate models and mappers are introduced only for a real difference (for example, converting an API timestamp to a `Date`); identical types are not duplicated.
- OpenAPI-based type generation is a possible future improvement, not a requirement.

### Rules carried over or reinforced

- Strict TypeScript; no explicit `any` (enforced by `tsconfig` `strict` and the `typescript-eslint` `no-explicit-any` rule).
- Backend functionality is reached exclusively through REST and the required Sanctum endpoints, using the shared Fetch client (credentials, XSRF and HTTP error handling per ADR 0006).
- Every data view handles loading, empty, error and success states.
- Authoritative business rules (suitability, permissions, application status) stay in the backend and are not duplicated in the browser.
- Reed and future AI providers are never called from the browser.

### Testing

Vitest, React Testing Library and MSW cover repository behaviour, mappings, use cases, hooks and components as appropriate; Playwright covers mocked UI checks and genuine full-stack journeys (ADR 0008).

## Consequences

- Each capability is self-contained and can be tested through its repository contract with MSW or simple fakes.
- More files per feature than a flat layout; the "only when justified" rule for use cases, models and mappers limits ceremony.
- ADR 0007's statement that API communication lives in `src/api/` is superseded by this layout; its stack, version and tooling decisions are unchanged.
- ADR 0006's reference to the client location is superseded: the shared client's target location is `src/shared/api/`. Its Sanctum, proxy, credentials, XSRF and CORS decisions are unchanged.
- Until a feature touches it, the scaffold's client remains at `src/api/client.ts` and the health check keeps its current structure, so the codebase temporarily contains both layouts.
