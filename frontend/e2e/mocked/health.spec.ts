import { expect, test } from '@playwright/test'

// API mocked with page.route(): verifies the UI states without a backend.

const healthy = { status: 'ok', database: 'ok' }

// The home page is protected: simulate an authenticated session.
test.beforeEach(async ({ page }) => {
  await page.route('**/api/user', (route) =>
    route.fulfill({ json: { data: { id: 1, name: 'Demo User', email: 'demo@example.test' } } }),
  )
})

test('shows healthy API and database status', async ({ page }) => {
  await page.route('**/api/health', (route) => route.fulfill({ json: healthy }))

  await page.goto('/')

  await expect(page.getByRole('heading', { name: 'CareerHub' })).toBeVisible()
  const panel = page.getByRole('status', { name: 'API health' })
  await expect(panel.locator('dt:has-text("API") + dd')).toHaveText('ok')
  await expect(panel.locator('dt:has-text("Database") + dd')).toHaveText('ok')
})

test('shows a degraded status when the database is unavailable', async ({ page }) => {
  await page.route('**/api/health', (route) =>
    route.fulfill({ status: 503, json: { status: 'degraded', database: 'unavailable' } }),
  )

  await page.goto('/')

  const panel = page.getByRole('status', { name: 'API health' })
  await expect(panel.locator('dt:has-text("API") + dd')).toHaveText('degraded')
  await expect(panel.locator('dt:has-text("Database") + dd')).toHaveText('unavailable')
})

test('shows an error and recovers after retry when the API is unreachable', async ({ page }) => {
  let calls = 0
  await page.route('**/api/health', (route) => {
    calls += 1
    // The app retries once by default, so fail the first two attempts.
    return calls <= 2 ? route.abort('connectionrefused') : route.fulfill({ json: healthy })
  })

  await page.goto('/')

  const alert = page.getByRole('alert')
  await expect(alert).toContainText('could not be reached')

  await alert.getByRole('button', { name: 'Retry' }).click()
  await expect(page.getByRole('status', { name: 'API health' })).toBeVisible()
})

test('shows a not-found page for unknown routes', async ({ page }) => {
  await page.route('**/api/health', (route) => route.fulfill({ json: healthy }))

  await page.goto('/no-such-page')

  await expect(page.getByRole('heading', { name: 'Page not found' })).toBeVisible()
})
