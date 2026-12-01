# 0009. Dependency versions and lockfiles

- Status: Accepted
- Date: 2026-12-01

## Decision

- Prefer stable, mutually compatible releases over the newest major. Peer ranges are checked before installing; conflicts are never overridden with `--force` or `--legacy-peer-deps`.
- `backend/composer.lock` and `frontend/package-lock.json` are committed. CI installs with `composer install` and `npm ci`, never `update`.
- Container images are pinned to exact tags; GitHub Actions to release tags.
- Installed baseline (2026-12-01): Laravel framework 13.45, Sanctum 4.5, PHPUnit 12.5 (the skeleton's constraint), Larastan 3.15 / PHPStan 2.3, Pint 1.32; React 19.3, Vite 8.4, TypeScript 6.0.3, Tailwind 4.3, React Router 8.5, TanStack Query 5.108, Vitest 5.1, MSW 3.0, Playwright 1.65, ESLint 10.16.

## Consequences

- Upgrades are deliberate changes reviewed through lockfile diffs.
