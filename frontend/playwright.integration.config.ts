import { defineConfig, devices } from '@playwright/test'

/**
 * Full-stack E2E: real Laravel backend + real PostgreSQL test database,
 * no API mocking. Uses dedicated ports (never the dev servers on 8000/5173)
 * and always starts fresh servers, so it can never attach to a running dev
 * backend that points at the development database.
 */
const backendPort = 8001
const frontendPort = 5174
const backendUrl = `http://127.0.0.1:${String(backendPort)}`

export default defineConfig({
  testDir: './e2e/integration',
  fullyParallel: false,
  workers: 1,
  forbidOnly: !!process.env.CI,
  retries: 0,
  reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
  use: {
    baseURL: `http://127.0.0.1:${String(frontendPort)}`,
    trace: 'retain-on-failure',
  },
  projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
  webServer: [
    {
      command: 'node e2e/integration/start-backend.mjs',
      url: `${backendUrl}/api/health`,
      reuseExistingServer: false,
      timeout: 120_000,
      stdout: 'pipe',
      env: { CAREERHUB_E2E_BACKEND_PORT: String(backendPort) },
    },
    {
      command: `npx vite --host 127.0.0.1 --port ${String(frontendPort)} --strictPort`,
      url: `http://127.0.0.1:${String(frontendPort)}`,
      reuseExistingServer: false,
      timeout: 60_000,
      env: { VITE_API_PROXY_TARGET: backendUrl },
    },
  ],
})
