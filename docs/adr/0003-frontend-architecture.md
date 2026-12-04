# 0003. Frontend Architecture

- Status: Accepted; amended by [0010](0010-proportionate-abstractions.md) ("Organisation by business capability": feature API modules replace repository contracts, implementations and contexts)
- Date: 2026-12-02 (consolidated pre-MVP baseline)
- Consolidates: former ADRs 0007 (2026-12-01, frontend stack) and 0010 (2026-12-01, feature-based architecture)

## Context

The SPA consumes the Laravel API exclusively through REST (ADR 0001). As capabilities are added (authentication, profiles, job search and the remaining MVP features), the frontend needs an agreed stack, a way to organise code, and a rule for keeping TypeScript types aligned with the API.

## Decision

### Stack

- React with TypeScript in strict mode, built with Vite (`@vitejs/plugin-react`).
- Tailwind CSS via `@tailwindcss/vite`.
- React Router (`createBrowserRouter`).
- TanStack React Query for server state.
- A small shared native `fetch` client in `src/shared/api/`; no axios.
- ESLint with `typescript-eslint` strict type-checked rules plus the React Hooks and React Refresh plugins, and Prettier. They replace the Vite template's oxlint.
- **TypeScript stays on 6.0.** TypeScript 7 is not adopted while `typescript-eslint` supports only `<6.1.0`; moving to it is a separate, deliberate upgrade.

### Organisation by business capability

```text
frontend/src/
├── app/                  # Router, providers and dependency composition
├── features/
│   └── <capability>/     # e.g. auth, profile, jobs
│       ├── pages/
│       ├── components/
│       ├── hooks/
│       ├── contracts/
│       ├── repositories/
│       ├── dtos/
│       ├── useCases/     # Only when justified
│       ├── models/       # Only when justified
│       └── mappers/      # Only when justified
└── shared/               # Cross-feature code: API client, session handling, shared vocabulary, components
```

Directories are created when a feature needs them, not in advance.

### Responsibilities and dependency flow

| Element                    | Responsibility                                                                                                                                   |
| -------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| Pages and components       | Render data and capture interaction; never make HTTP calls.                                                                                      |
| Hooks                      | Connect the React lifecycle and React Query to application behaviour. Server state uses dedicated React Query hooks; local UI state stays local. |
| Use cases                  | Coordinate meaningful multi-step workflows. Pure pass-through wrappers are not created.                                                          |
| Repository contracts       | Explicit TypeScript interfaces describing data-access behaviour.                                                                                 |
| Repository implementations | Call API endpoints through the shared Fetch client and map data when required.                                                                   |
| DTOs                       | Typed request and response shapes matching the public backend API.                                                                               |
| Models and mappers         | Optional frontend-specific representations, only where the representation genuinely differs from the DTO.                                        |

Dependency flow: component → hook → use case (if needed) → repository contract → repository implementation → shared HTTP client → Laravel API. Implementations are composed in `src/app/`; no dependency-injection framework is used.

ESLint import rules enforce the boundary: UI code (pages, components, hooks) does not import repository implementations or the API client, and only the shared client calls `fetch`.

_Amended by [ADR 0010](0010-proportionate-abstractions.md#frontend-amends-adr-0003): features reach the API through typed feature API modules (`api/`) in place of `contracts/` and `repositories/`. The dependency flow becomes component → hook → use case (if needed) → feature API module → shared HTTP client → Laravel API. ESLint stops pages and components from importing feature API modules, and only those modules import `apiRequest`. Use cases, models and mappers remain available when justified._

### API data contracts

- The **public REST API contract** (Laravel validation rules and API Resources), not internal PHP DTOs, is the source of truth for frontend DTOs. TypeScript DTOs match field names, types, nullability and response envelopes, and are updated when endpoints change.
- An API DTO is used directly when it meets the UI's needs. Separate models and mappers are introduced only for a real difference (for example, converting form input strings or an API timestamp); identical types are not duplicated.

### Rules

- No explicit `any` (enforced by `strict` and the `no-explicit-any` rule).
- Every data view handles loading, empty, error and success states.
- Authoritative business rules (suitability, permissions, application status) stay in the backend.
- Reed and future AI providers are never called from the browser.

## Rationale

- Organising by capability keeps each feature self-contained and testable through its repository contract.
- The "only when justified" rule for use cases, models and mappers limits ceremony while keeping the option when a feature needs it.
- Treating the REST contract as the source of truth keeps the frontend independent of backend internals.

## Alternatives considered

- **axios:** not used; a small native `fetch` wrapper covers credentials, CSRF and error handling.
- **TypeScript 7:** deferred until `typescript-eslint` supports it.
- **oxlint** (Vite template default): replaced by ESLint for the type-checked and React rules.
- **OpenAPI-based type generation:** a possible future improvement, not a requirement.

## Consequences and trade-offs

- More files per feature than a flat layout.
- DTOs are maintained by hand and can drift from the API; the mocked and full-stack test suites (ADR 0006) catch mismatches.
- The remaining scaffold pages in `src/pages/` are not refactored solely to match the structure; they move when a feature changes them.
