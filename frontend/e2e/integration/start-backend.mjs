// Starts the real Laravel backend for the Playwright integration suite.
//
// `php artisan serve` is avoided on purpose: it does not forward DB_* variables
// to its child process, which would fall back to the development database
// settings from .env (and then be stopped by the TestDatabaseGuard).
import { spawn } from 'node:child_process'
import { resolve } from 'node:path'
import {
  backendDir,
  backendEnv,
  backendPort,
  phpBinary,
  reedStubKey,
  reedStubPort,
  resetBackendDatabase,
} from './backend.ts'
import { startReedStub } from './reed-stub.mjs'

for (const name of ['DEMO_USER_NAME', 'DEMO_USER_EMAIL', 'DEMO_USER_PASSWORD']) {
  if (!process.env[name]) {
    console.error(`${name} must be provided by the Playwright integration config.`)
    process.exit(1)
  }
}

let php
try {
  php = phpBinary()
  resetBackendDatabase()
} catch (error) {
  console.error(`${error.message}\nRefusing to start the integration backend.`)
  process.exit(1)
}

const reedStub = startReedStub({ port: reedStubPort, apiKey: reedStubKey })

// Laravel's router script resolves index.php from the working directory,
// so the server runs from public/ (as `artisan serve` does).
const server = spawn(
  php,
  [
    '-S',
    `127.0.0.1:${backendPort}`,
    resolve(backendDir, 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'),
  ],
  { cwd: resolve(backendDir, 'public'), env: backendEnv, stdio: 'inherit' },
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
