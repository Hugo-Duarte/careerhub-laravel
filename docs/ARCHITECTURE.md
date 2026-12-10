# CareerHub — Architecture

This document describes CareerHub's current architecture and the conventions for working on it. The significant decisions and their rationale are recorded in the [architecture decision records](adr/README.md) (ADRs), which also define document authority and when a change needs an ADR; where this document and an ADR disagree, the ADR wins. Setup and quality commands live in the [README](../README.md), and the rules for the AI coding agent in [`CLAUDE.md`](../CLAUDE.md).

## 1. System overview

CareerHub is a modular monolith: a Laravel REST API and an independent React single-page application in one repository (ADR 0001). The browser reaches application data only through the API; Laravel owns business rules, persistence, authorisation and external integrations.

```mermaid
flowchart LR
    UI[React SPA] -->|REST / JSON, Sanctum session| API[Laravel API]
    API --> DB[(PostgreSQL 18)]
    API --> REED[Reed Jobseeker API]
    API -. planned .-> AI[AI provider, undecided]
```

- **Implemented:** authentication for a seeded account, professional profiles, job search through Reed, saved and manually entered jobs, deterministic suitability assessment of saved jobs (pass, fail or unknown for explicit criteria, with no invented weighted score; ADR 0011), and manual tracking of one application per saved job (ADR 0012).
- **Remaining MVP:** UI refinement, final verification and release.
- **Deferred:** LLM assessments, embeddings, retrieval-augmented generation and tool calling. The AI provider is undecided, and the AI architecture will be decided before implementation. pgvector is available in the database image but not enabled.
- **Out of scope:** separate services, scraping, automated applications, email sending, scheduled jobs and multi-tenancy.

The repository contains `backend/` (Laravel, Composer, PHPUnit), `frontend/` (React, npm, Vitest, Playwright), `docker/postgres/` (local database initialisation), `docs/` with `docs/adr/`, and `.github/workflows/` (backend, frontend and full-stack CI). The two applications have independent dependencies, builds and tests.

## 2. Backend architecture

The backend follows Laravel-first Clean Architecture (ADR 0002). Classes are grouped by business capability within each layer:

```text
backend/app/
├── Domain/                   # Entities, value objects, enums, invariants and business rules
│   ├── Profiles/             # ProfessionalProfile aggregate
│   ├── Jobs/                 # SavedJob entity, Salary, JobSource, SalaryPeriod
│   ├── Suitability/          # Deterministic suitability rules, reason codes and evidence (ADR 0011)
│   ├── JobApplications/      # JobApplication entity and ApplicationStatus (ADR 0012)
│   └── Shared/               # Vocabulary used by several capabilities (ContractType, WorkingHours)
├── Application/{Auth,Health,JobApplications,Jobs,Profiles,Suitability}/  # Use cases, DTOs, contracts, application exceptions
│   └── Contracts/ Dtos/ Exceptions/ UseCases/
├── Infrastructure/           # Contract implementations
│   ├── Persistence/{Health,JobApplications,Jobs,Profiles,Users}/  # Repositories, Models/, Mappers/; TestDatabaseGuard
│   ├── Integrations/Reed/    # Reed adapter and Mappers/
│   └── Auth/ Configuration/  # Session-guard authenticator, production configuration guard
├── Http/                     # Presentation, with routes/: Controllers/ Requests/ Resources/ Middleware/ RateLimiting/
└── Providers/                # Composition root: service providers bind contracts to implementations
```

Source-code dependencies point inwards: Presentation → Application → Domain. Infrastructure implements contracts defined in Application, and runtime calls reach it only through those contracts. The architecture test (`tests/Unit/Architecture/ArchitectureTest.php`) enforces this, and keeps Laravel's database, HTTP and routing components out of Domain and Application. Add folders only when a feature needs them, and do not refactor unrelated code merely to match a layout.

- Laravel functionality (helpers, collections, `Str`, `Arr`, Carbon and other support classes) is used in every layer. Prefer established Laravel functionality over custom implementations, and do not add abstractions only to hide Laravel.
- Framework availability does not move responsibilities: Eloquent models, database queries and outbound HTTP stay in Infrastructure; HTTP requests and responses stay in Presentation.
- Use collections freely, but keep `array_map` or `array_values` where a `list<…>` type must be preserved for static analysis: a collection's `all()` is typed as a keyed array.
- One invokable controller per endpoint: validate the request with a Form Request, build the input DTO, invoke the use case and return an API Resource. Controllers contain no business or persistence logic. A simple operation with no business rule or orchestration, such as showing a saved job, calls the application contract directly instead of a forwarding use case (ADR 0010).
- Protected controllers extend the base `Controller` and read the user id with `userId($request)`. Expected application exceptions (not found, conflict) are mapped to fixed responses in `bootstrap/app.php` and not reported; controllers do not catch them.
- Use cases depend on domain objects, DTOs and application contracts, never on concrete infrastructure. Repository contracts express application needs, not generic CRUD operations; implementations keep Eloquent models inside Infrastructure and map them to domain objects or DTOs.
- External integrations sit behind application contracts. Provider payloads are mapped to application DTOs inside the adapter, and provider terminology stays in its namespace (ADR 0008). The health check is a controller over `DatabaseHealthProbeContract`, with no use case or domain model.

## 3. Frontend architecture

The SPA uses React, strict TypeScript, Tailwind CSS, React Router, TanStack React Query and a shared native Fetch client, organised by business capability (ADR 0003).

```text
frontend/src/
├── app/                  # Router, layout and query client
├── features/
│   └── {auth,health,job-applications,jobs,profile,saved-jobs,suitability}/
│       ├── pages/ components/ hooks/
│       ├── api/ dtos/          # Feature API module with its response type guards; API DTOs
│       └── mappers/      # Where the UI representation differs from the DTO
├── shared/
│   ├── api/              # Shared Fetch client, HTTP errors and response type guards
│   ├── session/          # Session-wide cache handling
│   ├── employment/ salary/ formatting/  # Shared vocabulary, salary handling, date and URL formatting
│   └── components/       # Shared UI: form fields, buttons, alerts, loading states, page titles, pagination
├── pages/                # Remaining scaffold pages
├── mocks/                # MSW handlers (handlers.ts) and test fixtures (fixtures.ts)
└── test/                 # Test setup and helpers
```

- Data flows component → hook → use case (only for a genuinely complex workflow) → feature API module → shared client → Laravel API (ADR 0010). ESLint import rules enforce that pages, components and layouts do not import feature API modules, that only feature API modules import `apiRequest`, and that only the shared client calls `fetch`.
- Server state uses dedicated React Query hooks; local UI state stays local. Each feature defines its queries once with `queryOptions`, and query keys start with the capability name (`['jobs', …]`).
- Feature API modules check every response with the shared type guards. A success response in the wrong shape raises `InvalidResponseError`; `ApiError` is reserved for HTTP and network failures. Neither client errors nor invalid responses are retried.
- Job queries, which reach Reed through the backend, are not cancelled with `AbortSignal`: the backend completes the provider call regardless, and a cancelled query would be sent again when the page returns, using more of the provider quota. This is a decision for provider-backed queries, not a general frontend rule.
- Job queries set `staleTime` to five minutes, so a cached response is reused without a new provider request, for example when moving between results and a job. `staleTime` controls freshness only; how long an unused response stays cached is React Query's `gcTime`, which keeps its default of five minutes. Responses live only in memory and are cleared on sign-out.
- Every data view handles loading, empty, error and success states with the shared `LoadingStatus` and `ErrorAlert` components; features reuse `shared/components` rather than duplicating form fields, buttons or alerts. Every page sets its title with `PageTitle`, the main navigation marks the current section with `NavLink`, and the root route has an error boundary with a recoverable error page.
- Rows that users add and remove in a form have stable client-side ids as React keys, never array indexes.
- Authoritative suitability, permission and application-status rules stay in the backend. Reed and future AI providers are never called from the browser.

## 4. API and persistence

- The backend serves JSON only. Resource responses use Laravel's default `data` envelope; paginated collections add a `meta` object. Errors use Laravel's standard JSON error responses: `message`, plus `errors` keyed by field for validation (`422`), for example `skills.0.name`.
- JSON keys are snake_case and enumerations are exposed as their string values. Status codes in use: `401` unauthenticated, `403` login outside the SPA, `404` missing resource, `409` conflicting create, an edit the resource does not allow or a stale version, `419` CSRF failure, `422` validation or domain rule, `429` rate limit, `502` invalid provider response, `503` provider or database unavailable. API requests are never redirected.
- Field-level rules (fields, formats, lengths and ranges) are defined by the Form Requests and API Resources and pinned by the API tests; they are not repeated in the documentation.
- The public REST contract, not the internal PHP DTOs, is the source of truth for TypeScript DTOs, which match names, types, nullability and envelopes (ADR 0003). DTOs are interfaces or type aliases.
- API versioning and registration policy are not defined yet; settle them when needed rather than inventing requirements.

| Endpoint                                                                | Purpose                                                                                    | Decision |
| ----------------------------------------------------------------------- | ------------------------------------------------------------------------------------------ | -------- |
| `GET /api/health`                                                       | Public API and database health; `503` when degraded                                        | ADR 0001 |
| `POST /api/auth/login`, `POST /api/auth/logout`, `GET /api/user`        | Session authentication for the seeded account                                              | ADR 0005 |
| `GET`, `POST`, `PUT /api/profile`                                       | The authenticated user's professional profile                                              | ADR 0007 |
| `GET /api/jobs`, `GET /api/jobs/{jobId}`                                | Job search and details through the job provider                                            | ADR 0008 |
| `GET`, `POST /api/saved-jobs`                                           | The user's saved jobs, newest first; create a manual job                                   | ADR 0009 |
| `POST /api/saved-jobs/imports`                                          | Save a provider job as a snapshot; `409` if already saved                                  | ADR 0009 |
| `GET`, `PUT`, `DELETE /api/saved-jobs/{savedJobId}`                     | View, edit (manual jobs only) or remove one saved job                                      | ADR 0009 |
| `GET /api/saved-jobs/{savedJobId}/suitability`                          | Assess a saved job against the profile's preferences; `404` before `409` without a profile | ADR 0011 |
| `GET /api/job-applications`                                             | The user's applications, most recently updated first; optional `status` filter             | ADR 0012 |
| `GET`, `POST`, `PUT`, `DELETE /api/saved-jobs/{savedJobId}/application` | View, track, update (with `version`; `409` if stale) or stop tracking a job's application  | ADR 0012 |

**Persistence** (ADR 0004):

- PostgreSQL 18 runs in Docker for local development, with separate `careerhub` and `careerhub_test` databases. Change the schema only through migrations, and add tables with the features that need them.
- Enforce integrity in the database as well as the domain: foreign keys, unique indexes and named `CHECK` constraints for enum values. Use transactions where a write spans several rows or tables.
- Scope every query for private data to the authenticated owner; never trust a client-provided owner id. Eloquent runs in strict mode outside production (lazy loading, missing and discarded attributes raise errors).
- Profile child rows are recreated on update, so their ids are not stable (ADR 0007).
- Job applications use optimistic concurrency: an update applies only to the application `id` and `version` the client read, and increments the version (ADR 0012). Deleting a saved job deletes its application.
- Provider search results and job details are not stored or cached server-side (ADR 0008). The one exception is a job the user saves: its normalised fields are stored as a read-only snapshot with the time it was captured, never the raw provider payload (ADR 0009).

**Error handling:**

- Expected application outcomes, such as an existing or missing profile, are application exceptions. They, domain invariant violations and job provider failures are rendered centrally in `bootstrap/app.php`, which keeps HTTP concerns out of Domain and Application. Expected outcomes map to `404` or `409` with a fixed message and are not reported; anything else is reported as usual (ADR 0010).
- Error responses are generic: no stack traces, provider bodies, configuration values or credentials reach the client. Provider failures are logged by the adapter with the operation and status only. Unexpected exceptions use Laravel's standard handling; debug output is disabled in production (ADR 0005).

## 5. Engineering conventions

### Naming

| Element                               | Convention                                                                                                                                                                         |
| ------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Technical roles                       | Suffix naming the role, in PHP and TypeScript: `UseCase`, `Contract`, `Repository`, `Dto`, `Controller`, `Mapper`, `Exception`, `Assembler`; Eloquent models `Model` (`UserModel`) |
| Contract implementations              | The plain name without a technology prefix, e.g. `ProfessionalProfileRepository implements ProfessionalProfileRepositoryContract`; the namespace or folder shows the technology    |
| Domain entities, value objects, enums | Descriptive business names without technical suffixes, e.g. `ProfessionalProfile`, `YearMonth`                                                                                     |
| Test doubles                          | Descriptive prefix, e.g. `InMemory…`, `Fake…`                                                                                                                                      |
| Frontend feature API modules          | `<feature>Api.ts` in the feature's `api/` folder, exporting one function per endpoint, e.g. `savedJobsApi.ts` with `importJob`                                                     |
| React hooks and event handlers        | Hooks use the `use` prefix; handlers are `handle…` inside the component and `on…` for the props that receive them, e.g. `onSearch={handleSearch}`                                  |
| TypeScript booleans                   | `is`, `has`, `was` or `should` prefix, e.g. `isSubmitting`; props that mirror an HTML attribute keep its name (`disabled`, `required`)                                             |
| PHPUnit test methods                  | camelCase with the `#[Test]` attribute and no `test_` prefix                                                                                                                       |

- Directories are named after the role they contain (`Contracts`, `Dtos`, `UseCases`, `Models`, `Mappers`) and capabilities after the business area, using the same business term in both applications (for example `Jobs`, not `Vacancies`). Each stack keeps its own casing and number: backend namespaces are PascalCase plurals (`Profiles`), while frontend feature folders are lower-case and named from the user's view (`profile`, because each user has one).
- Assemblers (`ProfessionalProfileAssembler`, `SavedJobAssembler`) construct domain objects from input DTOs rather than orchestrating a workflow, so they are not use cases.
- Naming conventions are checked in review, not by automated tests, apart from Pint's camelCase rule for test methods.

### Coding standards

- Strict typing throughout: `declare(strict_types=1)` in every PHP file under `app/` and `tests/`, explicit parameter and return types in PHP, strict TypeScript with no explicit `any`. Files generated by Laravel (configuration, routes, migrations, bootstrap) keep the framework's form.
- Keep abstractions proportionate (ADR 0010): add a class, interface or layer only when it enforces a boundary, enables a substitution that is actually used, or holds shared behaviour. No forwarding classes, generic repositories or speculative abstractions; introduce cross-repository transaction abstractions only when an actual atomic workflow requires them.
- Default to no comments: code should be self-documenting. Comment only to explain non-obvious constraints, complex reasoning or necessary workarounds. Do not describe class responsibilities, method behaviour or steps already evident from the code. Keep PHPDoc and JSDoc where static analysis, type information or the API contract needs them.
- Pint, Larastan level 8, ESLint and Prettier define the enforced style.

### Dependency management

- Prefer stable, mutually compatible releases over the newest major. Check peer ranges before installing, and never override conflicts with `--force` or `--legacy-peer-deps`.
- `backend/composer.lock` and `frontend/package-lock.json` are committed and are the authoritative record of installed versions. CI installs with `composer install` and `npm ci`, never `update`. Container images are pinned to exact tags and GitHub Actions to release tags.
- Upgrades are deliberate changes reviewed through their lockfile diff. Upgrades that change the platform baseline (PHP, Laravel, PostgreSQL, React, Node) or contradict an ADR need an ADR; known compatibility constraints, such as staying on TypeScript 6.0, are recorded in the relevant ADR.

## 6. Testing and security

Test levels, tools, CI, quality gates and database safety rules are defined in ADR 0006.

- Include relevant negative, authorisation and failure cases with every feature. No placeholder tests.
- Backend use case tests use in-memory or fake contracts. Profile tests build data with payload builders and an in-memory repository rather than Eloquent model factories, because the domain aggregate, not the Eloquent model, is the unit under test.
- Frontend unit and component tests sit next to the code they test as `*.test.ts(x)`; Playwright specs live in `e2e/mocked` and `e2e/integration`. Component tests render through `renderRoute` in `src/test/render.tsx` with the application's query client, reach the API through the real feature API modules and MSW handlers, use `userEvent.setup()` for interactions, and query by role, label or text rather than CSS selectors.
- Every test blocks stray HTTP requests.
- CI success is evidence only after the relevant workflow has actually run and passed; never claim it otherwise.

### Test and demo data

| Term           | Meaning                                               | Examples                                                                                       |
| -------------- | ----------------------------------------------------- | ---------------------------------------------------------------------------------------------- |
| Test fixtures  | Predefined data used by automated tests               | `ProfilePayloads`, `testUser`, `testProfile` and `testJob` in `frontend/src/mocks/fixtures.ts` |
| Mock responses | Simulated responses from external dependencies        | `ReedMockResponses` with `Http::fake()`, MSW handlers, Playwright routes, the Reed stub server |
| Demo data      | Fictional data used to demonstrate the application    | The demo user and demo profile                                                                 |
| Seed data      | Data populated through database seeders               | `DemoUserSeeder`, `DemoProfileSeeder`                                                          |
| Test data      | General term where a more specific one is unnecessary |                                                                                                |

Use the most specific term in names and documentation rather than a generic prefix such as "synthetic". Test fixtures, mock responses, demo data and seed data are fictional: they contain no real personal information and no unauthorised third-party content, and real provider responses are never committed.

### Security and privacy

The security architecture is defined in ADR 0005. In day-to-day work:

- Keep credentials, secrets and real personal data (such as CVs) out of source control, logs and fixtures. Configuration comes from environment variables; `.env` files are git-ignored and `.env.example` files hold placeholders only.
- Validate all external input, require authentication on every non-public endpoint and enforce resource ownership.
- Treat provider responses, job text and other external content as untrusted: map it defensively and render it as text. Never expose provider credentials to the frontend or call providers from the browser.
- New endpoints inherit the `no-store, private` response policy; private data cached in the SPA must be cleared with the session.
- Production origins, HTTPS enforcement, HSTS, trusted proxies and cookie policy must be configured and approved before deployment.
