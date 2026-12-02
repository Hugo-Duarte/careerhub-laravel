import { expect, test } from '@playwright/test'
import { signIn } from './support.ts'

// No mocking: SPA -> Vite proxy -> Laravel -> PostgreSQL (careerhub_test).

test('the home page shows live API and database health from the real backend', async ({ page }) => {
  const healthResponse = page.waitForResponse(
    (response) => new URL(response.url()).pathname === '/api/health',
  )

  // The home page is protected; the health endpoint itself stays public (see below).
  await signIn(page)

  const response = await healthResponse
  expect(response.status()).toBe(200)
  expect(await response.json()).toEqual({ status: 'ok', database: 'ok' })

  const panel = page.getByRole('status', { name: 'API health' })
  await expect(panel).toBeVisible()
  await expect(panel.locator('dt:has-text("API") + dd')).toHaveText('ok')
  await expect(panel.locator('dt:has-text("Database") + dd')).toHaveText('ok')
})

test('the health endpoint is served by Laravel through the dev proxy', async ({ request }) => {
  const response = await request.get('/api/health', {
    headers: { Accept: 'application/json' },
  })

  expect(response.status()).toBe(200)
  expect(response.headers()['content-type']).toContain('application/json')
  expect(await response.json()).toEqual({ status: 'ok', database: 'ok' })
})

test('unknown API routes return a JSON 404 from Laravel', async ({ request }) => {
  const response = await request.get('/api/does-not-exist', {
    headers: { Accept: 'application/json' },
  })

  expect(response.status()).toBe(404)
  expect(response.headers()['content-type']).toContain('application/json')
})
