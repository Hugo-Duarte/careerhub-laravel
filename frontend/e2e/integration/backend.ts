// The real Laravel backend used by the integration suite: its environment and
// artisan runner, shared by start-backend.mjs and specs that need a fresh state.
//
// Safety: APP_ENV=testing activates the backend's TestDatabaseGuard, which
// aborts during bootstrap (before any migration runs) unless the database
// name ends in "_test".
import { spawnSync } from 'node:child_process'
import { dirname, resolve } from 'node:path'
import { fileURLToPath } from 'node:url'

export const backendDir = resolve(dirname(fileURLToPath(import.meta.url)), '../../../backend')
export const backendPort = process.env.CAREERHUB_E2E_BACKEND_PORT ?? '8001'
export const reedStubPort = Number(process.env.CAREERHUB_E2E_REED_STUB_PORT ?? '8002')
export const reedStubKey = 'e2e-reed-api-key'

const frontendHost = process.env.CAREERHUB_E2E_FRONTEND_HOST ?? '127.0.0.1:5174'

let php: string | undefined

// Resolve the real PHP executable once. On Windows `php` is often a .bat
// shim (e.g. Laravel Herd), which Node cannot spawn without a shell.
export function phpBinary(): string {
  if (php !== undefined) {
    return php
  }
  if (process.env.PHP_BINARY) {
    php = process.env.PHP_BINARY
    return php
  }
  const probe = spawnSync('php', ['-r', 'echo(PHP_BINARY);'], {
    encoding: 'utf8',
    shell: process.platform === 'win32',
  })
  const binary = probe.stdout.trim()
  if (probe.status !== 0 || !binary) {
    throw new Error('Could not locate the PHP executable; set PHP_BINARY explicitly.')
  }
  php = binary
  return php
}

// The web server receives DEMO_USER_*; specs see the E2E_DEMO_USER_* values the config generated.
export const backendEnv: NodeJS.ProcessEnv = {
  ...process.env,
  APP_ENV: 'testing',
  APP_DEBUG: 'false',
  APP_URL: `http://127.0.0.1:${backendPort}`,
  DB_CONNECTION: 'pgsql',
  DB_DATABASE: 'careerhub_test',
  DB_URL: '',
  // Each php -S request boots a fresh application, so sessions and the login
  // rate limiter need persistent stores (tables created by the migrations).
  SESSION_DRIVER: 'database',
  SESSION_DOMAIN: 'null',
  CACHE_STORE: 'database',
  SANCTUM_STATEFUL_DOMAINS: frontendHost,
  CORS_ALLOWED_ORIGINS: `http://${frontendHost}`,
  QUEUE_CONNECTION: 'sync',
  LOG_CHANNEL: 'stderr',
  DEMO_USER_NAME: process.env.DEMO_USER_NAME ?? process.env.E2E_DEMO_USER_NAME,
  DEMO_USER_EMAIL: process.env.DEMO_USER_EMAIL ?? process.env.E2E_DEMO_USER_EMAIL,
  DEMO_USER_PASSWORD: process.env.DEMO_USER_PASSWORD ?? process.env.E2E_DEMO_USER_PASSWORD,
  // Never a real key or the live provider: the adapter talks to the local stub.
  REED_API_KEY: reedStubKey,
  REED_API_BASE_URL: `http://127.0.0.1:${String(reedStubPort)}/api/1.0`,
}

function runArtisan(args: string[], description: string): void {
  const result = spawnSync(phpBinary(), ['artisan', ...args, '--no-interaction'], {
    cwd: backendDir,
    env: backendEnv,
    encoding: 'utf8',
  })
  if (result.status !== 0) {
    throw new Error(
      `${description} failed: ${result.error?.message ?? `${result.stdout}${result.stderr}`}`,
    )
  }
}

/** Recreates the schema and the demo account, leaving the demo user with no profile or saved jobs. */
export function resetBackendDatabase(): void {
  runArtisan(['migrate:fresh', '--force'], 'Backend migration')
  runArtisan(['db:seed', '--class=DemoUserSeeder'], 'Demo user seeding')
}
