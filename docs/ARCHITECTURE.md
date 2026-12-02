# CareerHub — Application architecture

**Baseline:** Laravel MVP | 1 December 2026

This document describes the agreed architecture and intended conventions, not a verified inventory of implemented features. Individual decisions and their rationale live in `docs/adr/`. Setup and quality commands live in `README.md`. Agent workflow and approval rules live in `CLAUDE.md`. Where this document and an ADR disagree, the ADR wins; document authority is defined in ADR 0016.

## 1. System overview

CareerHub is a modular monolith with an independent React single-page application and a Laravel REST API in one Git repository. The browser accesses application data through the API; Laravel owns business rules, persistence, authorisation and external integrations. The .NET learning project is separate.

```mermaid
flowchart LR
    UI[React SPA] -->|REST / JSON| API[Laravel API]
    API --> DB[(PostgreSQL)]
    API --> REED[Reed API]
    API -. future .-> AI[AI provider TBD]
```

The current phase covers professional profiles, Reed job search, manual and saved jobs, deterministic suitability and application tracking. LLM assessments, embeddings, RAG and bounded tool calling are deferred, not removed from the MVP objectives. No separate AI service, microservices, scheduled jobs or automated applications.

## 2. Repository structure

```text
careerhub-laravel/
├── backend/              # Laravel API, Composer and PHPUnit
├── frontend/             # React SPA, npm and frontend tests
├── docker/postgres/      # Local database initialisation
├── docs/                 # Architecture documentation
│   └── adr/              # Individual architectural decisions
├── .github/workflows/    # Backend, frontend and full-stack CI
├── docker-compose.yml
├── .env.example
├── CLAUDE.md
└── README.md
```

Both applications have independent dependencies, builds and tests. Preserve lockfiles and the approved dependency baseline. The folder layouts below are intended conventions; create directories and classes as features require them.

## 3. Backend — Clean Architecture

| Layer            | Responsibilities                                                                                                                         |
| ---------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| Domain           | Entities, value objects, enums, invariants and authoritative business rules. No persistence, HTTP or infrastructure concerns.            |
| Application      | Use cases, input/output DTOs and contracts. Coordinates operations using domain rules and abstractions; no persistence or HTTP concerns. |
| Infrastructure   | Repository implementations, Eloquent models, persistence mappings and external provider adapters.                                        |
| Presentation     | Routes, invokable controllers, Form Requests and API Resources where appropriate.                                                        |
| Composition root | Laravel service providers bind contracts to implementations.                                                                             |

Source-code dependencies point inwards: Presentation → Application → Domain; Infrastructure implements inward-defined contracts. Runtime calls may reach infrastructure through those contracts. The domain never imports infrastructure.

CareerHub is a Laravel application: Laravel functionality (helpers, collections, `Str`, `Arr`, Carbon and other support classes) is used in every layer, and established Laravel functionality is preferred over custom implementations (ADR 0019). Layers are separated by responsibility, not by framework use: Eloquent models, database queries and outbound HTTP stay in Infrastructure, and HTTP requests and responses stay in Presentation. The backend architecture test enforces dependency direction and these responsibilities. Use collections freely, but keep `array_map` or `array_values` where a `list<…>` type must be preserved for static analysis: a collection's `all()` is typed as a keyed array.

### Naming

Class names state their role (ADR 0017). Checked in review, not by automated tests.

| Element                               | Convention                                                                                                                                            |
| ------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| Use cases                             | Descriptive name with `UseCase` suffix, e.g. `CreateProfessionalProfileUseCase`                                                                       |
| Contracts                             | `Contract` suffix; the production implementation takes the plain name, e.g. `ProfessionalProfileRepository implements …RepositoryContract` (ADR 0015) |
| Repositories                          | `Repository` suffix                                                                                                                                   |
| DTOs                                  | `Dto` suffix, in PHP and TypeScript                                                                                                                   |
| Eloquent models                       | `Model` suffix, e.g. `UserModel`                                                                                                                      |
| Controllers                           | `Controller` suffix                                                                                                                                   |
| Mappers                               | `Mapper` suffix                                                                                                                                       |
| Exceptions                            | `Exception` suffix                                                                                                                                    |
| Domain entities, value objects, enums | Descriptive business names without technical suffixes, e.g. `ProfessionalProfile`, `YearMonth`                                                        |
| React hooks                           | `use` prefix                                                                                                                                          |

`ProfessionalProfileAssembler` keeps its name: it constructs a domain aggregate rather than orchestrating a workflow. Test doubles keep a descriptive prefix (`InMemory…`, `Fake…`).

### Organisation

Group related classes by business capability within each layer when useful. Example for the jobs capability (illustrative; add folders only when needed):

```text
backend/app/
├── Domain/Jobs/
│   ├── Entities/
│   └── ValueObjects/
├── Application/Jobs/
│   ├── Contracts/
│   ├── Dtos/
│   └── UseCases/
├── Infrastructure/
│   ├── Persistence/Jobs/
│   │   ├── Models/
│   │   ├── Repositories/
│   │   └── Mappers/
│   └── Integrations/Reed/
├── Http/
│   ├── Controllers/Jobs/
│   ├── Requests/Jobs/
│   └── Resources/Jobs/
└── Providers/
```

- Use one invokable controller per application endpoint. Validate and authorise the request, construct the input DTO, invoke the use case and transform its result into an HTTP response. No business or persistence logic in controllers.
- Use explicit repository contracts and implementations for domain persistence. Contracts express application/domain needs, not generic CRUD abstractions. Keep Eloquent models inside infrastructure; use mappings where needed.
- Use typed PHP, explicit return types and focused DTOs. Use cases may depend on domain objects and application contracts, not concrete infrastructure.
- Keep external integrations behind application contracts. Map Reed payloads to internal representations before exposing them to use cases; Reed terminology stays in `Infrastructure/Integrations/Reed` (ADR 0018).
- Domain vocabulary used by more than one capability lives in `Domain/Shared` (currently `ContractType` and `WorkingHours`).
- Introduce cross-repository transaction abstractions only when an actual atomic workflow requires them.
- The infrastructure health check follows the same layout as other capabilities (`Application/Health/{Contracts,Dtos,UseCases}`, `Infrastructure/Persistence/Health`). Do not add a speculative domain model or further use cases to it.

## 4. Frontend — feature-based architecture

React, TypeScript (strict mode), Tailwind CSS, React Router, TanStack React Query and a shared native Fetch client are the approved stack.

```text
frontend/src/
├── app/                  # Router, providers and dependency composition
├── features/
│   └── jobs/
│       ├── pages/
│       ├── components/
│       ├── hooks/
│       ├── contracts/
│       ├── repositories/
│       ├── dtos/
│       ├── useCases/     # When justified
│       ├── models/       # When justified
│       └── mappers/      # When justified
└── shared/
    ├── api/             # Shared Fetch client and HTTP errors
    └── components/
```

| Component                  | Responsibility                                                               |
| -------------------------- | ---------------------------------------------------------------------------- |
| Pages and components       | Render data and capture interaction; no direct HTTP calls.                   |
| Hooks                      | Connect React lifecycle and React Query to application behaviour.            |
| Use cases                  | Coordinate meaningful multi-step workflows; omit pure pass-through wrappers. |
| Repository contracts       | Explicit TypeScript interfaces for data-access behaviour.                    |
| Repository implementations | Call API endpoints using the shared client and map data when required.       |
| DTOs                       | Typed request and response shapes matching the public backend API.           |
| Models and mappers         | Optional frontend-specific representations and transformations.              |

Dependency flow: component → hook → use case (if needed) → repository contract → implementation → shared HTTP client → Laravel API. Compose implementations at an appropriate boundary; no dependency-injection framework is required.

Adopt this structure incrementally as relevant features are implemented (ADR 0010). The shared HTTP client and response type guards live in `src/shared/api/`, session-wide cache handling in `src/shared/session/` and vocabulary shared by profiles and jobs in `src/shared/employment/`. The remaining scaffold pages in `src/pages/` are not refactored solely to match the new structure.

### API data contracts

The **public REST API contract**, not the internal PHP application DTO, is the source of truth for frontend DTOs. Laravel request validation and response resources define the exposed data shape. TypeScript DTOs must match names, types, nullability and response envelopes. Keep them aligned when endpoints change. Use interfaces for repository contracts and typed DTOs (interfaces or type aliases as appropriate).

Use an API DTO directly when it meets the UI's needs. Create separate models and mappers only when the representation genuinely differs (for example, converting an API timestamp into a Date). Avoid duplicating identical types or transforming fields without a reason. Automated OpenAPI-based generation is a possible future improvement, not an approved requirement.

Use dedicated React Query hooks for server state and cache management; keep local UI state local. Handle loading, empty, error and success states. Do not duplicate authoritative suitability, permission or application-status rules in the browser. Do not call Reed or future AI providers directly from the browser.

## 5. HTTP and authentication

- Laravel serves the application API as JSON; no Blade-based application UI, Livewire or Inertia. React accesses backend functionality through REST endpoints and required Sanctum authentication endpoints.
- Sanctum SPA cookie authentication uses stateful requests, CSRF protection and a same-origin development proxy. MVP authentication (ADR 0011): `POST /api/auth/login` (422 with a generic message for invalid credentials, rate-limited per normalised email and IP and per IP, 429 when exceeded; a successful login resets only the email-and-IP counter, ADR 0014), `POST /api/auth/logout` and `GET /api/user`; the session is regenerated on login and invalidated on logout. Login requests that are not first-party SPA requests (no Sanctum session) receive 403. Unauthenticated access to protected endpoints returns 401 JSON. Private API routes use `auth:sanctum`; a route-inventory test enforces this against a public allowlist. Development uses `127.0.0.1` consistently with host-only cookies (`SESSION_DOMAIN=null`).
- The Vite dev proxy routes `/api` and `/sanctum` to Laravel; use the shared Fetch client for credentials, CSRF and HTTP error handling. Production origins, cookie policy and HTTPS settings must be approved before deployment.
- All backend responses carry `Cache-Control: no-store, private`. The SPA clears cached queries and settled mutations on logout, on any 401 and before a new login, discards results of mutations that complete after the session changed, and does not retain the login password in the mutation cache (ADR 0012).
- In production the backend refuses to boot unless debug is off, the session cookie is `Secure` and `HttpOnly` and `APP_URL` uses https (ADR 0012). This does not enforce HTTPS; redirection, HSTS and trusted proxies are deployment tasks. Deployment must provide the production configuration before `composer install`: its `package:discover` script boots the application, which the guard refuses without it (or install with `--no-scripts` and run `php artisan package:discover` afterwards).
- Authorise protected operations and scope persistence queries to the authenticated owner. Do not trust client-provided ownership identifiers. Do not leak sensitive errors.
- Professional profile (ADR 0013): `GET /api/profile` (404 when none exists), `POST /api/profile` (201, 409 when one exists) and `PUT /api/profile` (full replacement, 404 when none exists), all scoped to the authenticated user with no profile id in the URL.
- Jobs (ADR 0018): `GET /api/jobs` (keyword or location search with filters, 25 results per page, at most 100 pages) and `GET /api/jobs/{jobId}` (404 when unavailable), limited to 30 requests per minute per user. Provider failures return a generic 503, or 502 for an invalid provider response.
- Health probe: `GET /api/health` returns 200 when healthy and 503 when the database is unavailable, without internal error details.
- Resource responses use Laravel's default `data` envelope and errors use Laravel's standard JSON error responses (ADR 0011). API versioning, pagination, money/date representations and registration policy must be settled when needed; do not invent requirements.

## 6. Persistence and integrations

PostgreSQL 18 with pgvector available runs in Docker for local development. Laravel and React run independently on the host. The database port is bound to loopback, with a named persistent volume at `/var/lib/postgresql`. Use environment variables and gitignored local configuration.

- Separate `careerhub` and `careerhub_test` databases; enforce test isolation before migrations or destructive operations. Integration tests must use dedicated servers and ports without reusing development servers.
- Use migrations, constraints and transactions where warranted. The detailed schema will be designed with the features; do not add speculative tables.
- Profile updates recreate skill and employment rows, so their identities are not stable. Stable identities require a new ADR amending ADR 0013 before evidence references, embeddings or RAG are introduced.
- Reed is the approved job-search provider, integrated as described in ADR 0018. The API key stays server-side (`REED_API_KEY`) and the base URL is fixed outside the testing environment. Reed data is not stored or cached server-side. Reed's usage terms, storage permissions and rate limits are not yet confirmed and must be verified before live use. Automated tests use fake adapters, HTTP mocks or a local Reed stub server; live checks require explicit approval.
- Suitability rules are deterministic, returning pass, fail or unknown for explicit criteria; no invented weighted score.
- pgvector is available but enabling the extension and implementing embeddings are deferred. The AI provider and model choices remain open. Future AI integrations must use explicit contracts and validated outputs, source-linked evidence, bounded read-only tools and human review. Detailed AI architecture will be approved before implementation.

## 7. Quality and verification

| Scope    | Tools and expectations                                                                                                                                                               |
| -------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Backend  | PHPUnit for domain and use case unit tests, API and PostgreSQL persistence integration tests; Larastan level 8; Pint. Use camelCase test methods with `#[Test]`.                     |
| Frontend | Vitest, React Testing Library and MSW; cover repository behaviour, mappings, use cases, hooks and components as appropriate. ESLint, formatting, type checking and production build. |
| Browser  | Playwright mocked frontend checks and genuine full-stack journeys against Laravel and PostgreSQL. Backend external-provider fakes for full-stack tests.                              |
| CI       | Backend, frontend and E2E GitHub Actions workflows; retain shared-config triggers and checks on main. No real external service calls or production secrets.                          |

### Test and demo data

| Term           | Meaning                                               | Examples                                                                                       |
| -------------- | ----------------------------------------------------- | ---------------------------------------------------------------------------------------------- |
| Test fixtures  | Predefined data used by automated tests               | `ProfilePayloads`, `testUser`, `testProfile` and `testJob` in `frontend/src/mocks/handlers.ts` |
| Mock responses | Simulated responses from external dependencies        | `ReedMockResponses` with `Http::fake()`, MSW handlers, Playwright routes, the Reed stub server |
| Demo data      | Fictional data used to demonstrate the application    | The demo user and demo profile                                                                 |
| Seed data      | Data populated through database seeders               | `DemoUserSeeder`, `DemoProfileSeeder`                                                          |
| Test data      | General term where a more specific one is unnecessary |                                                                                                |

Use the most specific term in names and documentation rather than a generic prefix such as "synthetic". Test fixtures, mock responses, demo data and seed data are fictional: they contain no real personal information and no unauthorised third-party content, and real provider responses are never committed as fixtures.

Include relevant negative, authorisation and failure cases alongside each feature. Keep test configuration isolated from the development database. Follow ADR 0005 for database safety. Report actual check results and never weaken tests to obtain a pass. Use the verified commands in README.md. CI success is evidence only after the workflow actually runs.

## 8. Security and governance

Keep credentials and real CV/personal data out of source control and logs. Use fictional demo data and test fixtures; treat job text and provider responses as untrusted input. No scraping, email sending, automated applications, multi-tenancy or scheduled jobs in the MVP.

The engineering owner decides. Which changes need an ADR, the handling of external content and the compliance checks are defined in ADR 0016; changes that need explicit approval are listed in `CLAUDE.md`. Do not refactor unrelated code merely to match an illustrative folder tree. This document does not authorise implementation, commits or changes to approved dependencies.

## 9. Decision references

`docs/adr/README.md` lists every decision with its status, amendments and supersessions. Identify any ADRs that apply to a change before planning it, and raise any inconsistency with the owner before changing an accepted decision (ADR 0016).
