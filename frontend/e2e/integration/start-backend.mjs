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

const backendDir = resolve(dirname(fileURLToPath(import.meta.url)), '../../../backend')
const port = process.env.CAREERHUB_E2E_BACKEND_PORT ?? '8001'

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

const env = {
  ...process.env,
  APP_ENV: 'testing',
  APP_DEBUG: 'false',
  APP_URL: `http://127.0.0.1:${port}`,
  DB_CONNECTION: 'pgsql',
  DB_DATABASE: 'careerhub_test',
  DB_URL: '',
  SESSION_DRIVER: 'array',
  CACHE_STORE: 'array',
  QUEUE_CONNECTION: 'sync',
  LOG_CHANNEL: 'stderr',
}

const migrate = spawnSync(php, ['artisan', 'migrate:fresh', '--force', '--no-interaction'], {
  cwd: backendDir,
  env,
  stdio: 'inherit',
})
if (migrate.status !== 0) {
  console.error(
    'Backend migration failed; refusing to start the integration backend.',
    migrate.error ? `(${migrate.error.message})` : '',
  )
  process.exit(migrate.status ?? 1)
}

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

const stop = () => server.kill()
process.on('SIGINT', stop)
process.on('SIGTERM', stop)
server.on('exit', (code) => process.exit(code ?? 0))
