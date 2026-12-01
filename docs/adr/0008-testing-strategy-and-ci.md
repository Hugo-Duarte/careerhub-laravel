# 0008. Testing strategy and CI

- Status: Accepted
- Date: 2026-12-01

## Decision

- Backend: PHPUnit unit tests (use cases, guard rules) and feature tests (HTTP, console, persistence) against PostgreSQL `careerhub_test`; Larastan level 8; Pint (Laravel preset).
- Frontend: Vitest + React Testing Library with MSW for API mocks; ESLint, Prettier and `tsc -b`.
- Playwright, two separate configurations:
  - `playwright.config.ts`: API mocked with `page.route()`, Vite on 5173, no backend.
  - `playwright.integration.config.ts`: no mocks; real Laravel on dedicated port 8001 (fresh-migrated `careerhub_test`) and Vite on dedicated port 5174 with `reuseExistingServer: false`, so it never attaches to development servers.
- No placeholder tests; the skeleton's example tests were removed.
- PHPUnit test methods are marked with the `#[Test]` attribute and named in camelCase (no `test_` prefix). PHPUnit 12 no longer supports `@test` docblock annotations, so attributes are used. `pint.json` overrides the Laravel preset's `php_unit_method_casing` rule to `camel_case` so Pint enforces this.
- GitHub Actions: `backend.yml`, `frontend.yml`, `e2e.yml`. Pull requests are path-filtered on the relevant app directories plus shared configuration (the workflow file itself, `docker-compose.yml`, `docker/**`, root `.env.example`, `.editorconfig`, `.gitattributes`); pushes to `main` always run every workflow.
- External services (Reed, AI providers) are mocked in CI; real-provider smoke tests are explicit opt-in and never run in CI.

## Consequences

- The integration E2E job needs PHP, Node and a PostgreSQL service and is the slowest job.
