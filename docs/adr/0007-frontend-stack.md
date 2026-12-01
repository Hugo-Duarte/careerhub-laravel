# 0007. Frontend stack

- Status: Accepted. The frontend directory conventions are superseded by [ADR 0010](0010-frontend-feature-based-architecture.md); all other decisions remain in force.
- Date: 2026-12-01

## Decision

- React 19.3; Vite 8.4 with `@vitejs/plugin-react` 6.3.
- TypeScript ~6.0.3. TypeScript 7.0 is not adopted because `typescript-eslint` 8.74 supports only `<6.1.0`.
- Styling: Tailwind CSS 4.3 via `@tailwindcss/vite`.
- Routing: React Router 8.5 (`createBrowserRouter`).
- Server state: TanStack Query 5.
- HTTP: a small native `fetch` wrapper (`src/api/client.ts`); no axios.
- Lint/format: ESLint 10 with `typescript-eslint` strict type-checked rules plus React Hooks and React Refresh plugins; Prettier 3. The Vite template's oxlint was replaced accordingly.
- API communication lives in `src/api/`, separate from presentation components; components handle loading, error and success states.

## Consequences

- Moving to TypeScript 7 waits for `typescript-eslint` support and is a separate, deliberate upgrade.
