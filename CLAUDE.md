# CareerHub — Laravel MVP

## Project purpose

Build a demonstrable personal job-search assistant within a five-working-day MVP timebox. Use established Laravel engineering practices and Claude Code to accelerate delivery. The engineering owner retains responsibility for architectural decisions, verification and approval.

- Current phase: non-AI features first (profile, Reed job search, manual vacancy entry, saved vacancies, deterministic suitability and application tracking).
- AI assessments, embeddings, RAG and bounded tool calling are deferred until explicitly scheduled. The AI provider is undecided.
- The C#/.NET version is a separate learning project and is outside this repository.

## Approved technology and repository structure

- `backend/`: Laravel REST API, PHP, Composer.
- `frontend/`: independent React application using TypeScript; consume backend data exclusively through REST API endpoints.
- PostgreSQL with pgvector; Docker for local infrastructure.
- Reed API for job search; keep the provider behind an application contract and infrastructure adapter.
- GitHub Actions for CI; PHPUnit, Larastan and Pint for the backend; Vitest, React Testing Library, MSW and Playwright for the frontend.
- Do not introduce Livewire, Inertia or a Blade-based application UI.
- Propose exact versions, dependency choices and unresolved configuration before installation; do not assume they have been approved.

## Backend architecture

Follow Clean Architecture. Dependencies point inwards; wire implementations to contracts at the composition root using Laravel's service container.

- Domain: framework-independent entities, value objects, enums and business rules. Do not import Eloquent, HTTP or infrastructure dependencies.
- Application: explicit use cases, DTOs and contracts. Use cases orchestrate operations and depend on abstractions, not concrete infrastructure classes.
- Infrastructure: implement repository contracts, Eloquent persistence models and mapping, and external API adapters. Do not expose Eloquent models across the application boundary.
- Presentation: use invokable controllers (`__invoke`) for application API endpoints, Form Requests for input validation and API Resources for response transformation where appropriate.
- Controllers remain thin: validate/authorise, construct input DTOs, invoke a use case and return an HTTP response. No persistence or business logic in controllers.
- Use explicit repository contracts and implementations for domain persistence. Keep contracts focused on application/domain needs; avoid generic repositories and speculative abstractions.
- Keep external provider payloads separate from internal DTOs. Use typed PHP and explicit return types.

## Frontend architecture

- Use React, TypeScript and Tailwind CSS.
- Keep components focused and separate pages, reusable components, API services and application types.
- All application data and mutations go through Laravel REST API endpoints, even within the same repository.
- Keep business rules within the backend.
- Handle loading, empty, error and success states.
- Keep API types aligned with actual backend contracts.
- Do not expose server secrets or call Reed or future AI providers directly from the browser.
- Propose routing, state management and HTTP client choices before adding dependencies.

## Testing and verification

- Implement relevant automated tests with each feature, including negative cases and authorisation where applicable.
- Backend: PHPUnit unit tests for domain rules/use cases and feature/integration tests for API and persistence behaviour. Use PostgreSQL for database-specific integration tests.
- Frontend: Vitest and React Testing Library for behaviour; MSW for API mocks; Playwright for critical end-to-end user journeys.
- Mock external services in automated CI. Real provider smoke tests must be explicit opt-in operations using private credentials.
- Run relevant tests, linting, static analysis and frontend type checking/build before reporting completion. Do not weaken checks or tests to make them pass.
- Report actual executed commands and results; distinguish failed, skipped and unrun checks.
- Once the project is scaffolded, document verified setup and test commands in README.md and reference them here as needed.
- Commands: see README.md "Quality checks" (backend: `composer lint|analyse|test`; frontend: `npm run lint|format:check|typecheck|build`, `npm test`, `npm run test:e2e`, `npm run test:e2e:integration`). Tests may only target databases ending in `_test` (ADR 0005). Decisions live in `docs/adr/`.
- Use camelCase test method names with PHPUnit's #[Test] attribute instead of the test\_ prefix.

## Security and privacy

- Never commit, print or disclose credentials, API keys or real CV/personal data. Use environment variables and safe placeholders in example configuration.
- Validate all external input, enforce authentication and resource ownership, and avoid leaking sensitive data in logs or errors.
- Use synthetic demo/test data. Treat Reed responses and vacancy descriptions as untrusted input.
- Do not scrape job sites, automate applications, send emails or introduce scheduled jobs or multi-tenancy as part of the MVP.
- Ask for approval before accessing live paid services, changing security-sensitive configuration or performing destructive operations.

## Working workflow

- Read relevant approved requirements, architecture, ADRs and backlog entries when available. Do not assume missing documents exist.
- For each task, first propose a concise plan with affected files, design choices, tests, risks and acceptance criteria. Wait for explicit approval before editing project files or running mutating commands.
- Keep changes within the approved task. Ask before changing architecture, adding unapproved dependencies or expanding scope. Do not refactor unrelated code.
- Do not commit, push, merge, deploy or create external resources without explicit approval.
- Preserve existing user changes. Never perform destructive Git or database operations without explicit approval.
- Use repository documentation to record approved decisions, progress and blockers. Keep this file concise; put detailed specifications in `docs/` when created.

## Definition of done

A task is ready for human review when its acceptance criteria are addressed, architecture is respected, relevant tests and quality checks have been run or explicitly reported as blocked, and documentation is updated where needed. Summarise changes, verification results, known limitations and decisions requiring approval. Do not claim the task is complete or approved on the engineering owner's behalf.
