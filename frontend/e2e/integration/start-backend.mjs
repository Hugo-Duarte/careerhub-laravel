// Starts the real Laravel backend for the Playwright integration suite.
//
// Safety: APP_ENV=testing activates the backend's TestDatabaseGuard, which
// aborts during bootstrap (before any migration runs) unless the database
// name ends in "_test". `php artisan serve` is avoided on purpose: it does not
// forward DB_* variables to its child process, which would fall back to the
// development database settings from .env (and then be stopped by the guard).
import { spawn, spawnSync } from 'node:child_process'
import { dirname, resolve } from 'node:path'
import { fileURLToPath } from 'node:url'
import { startReedStub } from './reed-stub.mjs'

const backendDir = resolve(dirname(fileURLToPath(import.meta.url)), '../../../backend')
const port = process.env.CAREERHUB_E2E_BACKEND_PORT ?? '8001'
const reedStubPort = Number(process.env.CAREERHUB_E2E_REED_STUB_PORT ?? '8002')
const reedStubKey = 'synthetic-e2e-reed-key'

// Resolve the real PHP executable once. On Windows `php` is often a .bat
// shim (e.g. Laravel Herd), which Node cannot spawn without a shell.
function resolvePhpBinary() {
  if (process.env.PHP_BINARY) {
    return process.env.PHP_BINARY
  }
  const probe = spawnSync('php', ['-r', 'echo(PHP_BINARY);'], {
    encoding: 'utf8',
    shell: process.platform === 'win32',
  })
  const binary = probe.stdout?.trim()
  if (probe.status !== 0 || !binary) {
    console.error('Could not locate the PHP executable; set PHP_BINARY explicitly.')
    process.exit(1)
  }
  return binary
}

const php = resolvePhpBinary()

const frontendHost = process.env.CAREERHUB_E2E_FRONTEND_HOST ?? '127.0.0.1:5174'

for (const name of ['DEMO_USER_NAME', 'DEMO_USER_EMAIL', 'DEMO_USER_PASSWORD']) {
  if (!process.env[name]) {
    console.error(`${name} must be provided by the Playwright integration config.`)
    process.exit(1)
  }
}

const env = {
  ...process.env,
  APP_ENV: 'testing',
  APP_DEBUG: 'false',
  APP_URL: `http://127.0.0.1:${port}`,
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
  // Never a real key or the live provider: the adapter talks to the local stub.
  REED_API_KEY: reedStubKey,
  REED_API_BASE_URL: `http://127.0.0.1:${String(reedStubPort)}/api/1.0`,
}

function runArtisan(args, description) {
  const result = spawnSync(php, ['artisan', ...args, '--no-interaction'], {
    cwd: backendDir,
    env,
    stdio: 'inherit',
  })
  if (result.status !== 0) {
    console.error(
      `${description} failed; refusing to start the integration backend.`,
      result.error ? `(${result.error.message})` : '',
    )
    process.exit(result.status ?? 1)
  }
}

runArtisan(['migrate:fresh', '--force'], 'Backend migration')
runArtisan(['db:seed', '--class=DemoUserSeeder'], 'Demo user seeding')

const reedStub = startReedStub({ port: reedStubPort, apiKey: reedStubKey })

// Laravel's router script resolves index.php from the working directory,
// so the server runs from public/ (as `artisan serve` does).
const server = spawn(
  php,
  [
    '-S',
    `127.0.0.1:${port}`,
    resolve(backendDir, 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'),
  ],
  { cwd: resolve(backendDir, 'public'), env, stdio: 'inherit' },
)

const stop = () => {
  reedStub.close()
  server.kill()
}
process.on('SIGINT', stop)
process.on('SIGTERM', stop)
server.on('exit', (code) => {
  reedStub.close()
  process.exit(code ?? 0)
})
