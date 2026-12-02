import { expect, test } from '@playwright/test'
import { demoCredentials, signIn, submitLogin } from './support.ts'

// No mocking: SPA -> Vite proxy -> Laravel (Sanctum) -> PostgreSQL (careerhub_test).
// The demo user is seeded by DemoUserSeeder with per-run credentials.

const spaOrigin = 'http://127.0.0.1:5174'

test('guests are redirected from the protected home page to the login page', async ({ page }) => {
  await page.goto('/')

  await expect(page).toHaveURL(/\/login$/)
  await expect(page.getByRole('heading', { name: 'Sign in to CareerHub' })).toBeVisible()
})

test('unauthenticated API requests are rejected with 401', async ({ request }) => {
  const response = await request.get('/api/user', { headers: { Accept: 'application/json' } })

  expect(response.status()).toBe(401)
  expect(await response.json()).toEqual({ message: 'Unauthenticated.' })
})

test('invalid credentials are rejected with a generic error', async ({ page }) => {
  const { email } = demoCredentials()
  await page.goto('/login')

  const loginResponse = page.waitForResponse((r) => r.url().endsWith('/api/auth/login'))
  await submitLogin(page, email, 'definitely-not-the-password')

  expect((await loginResponse).status()).toBe(422)
  await expect(page.getByRole('alert')).toHaveText('These credentials do not match our records.')
  await expect(page).toHaveURL(/\/login$/)
  expect((await page.request.get('/api/user')).status()).toBe(401)
})

test('valid credentials sign in and the session survives a page refresh', async ({ page }) => {
  const { name } = demoCredentials()

  await signIn(page)
  await expect(page).toHaveURL(/\/$/)

  await page.reload()

  await expect(page.getByText('Signed in as')).toContainText(name)
  await expect(page.getByRole('heading', { name: 'CareerHub' })).toBeVisible()
})

test('logout invalidates the session, including copies of the old session cookie', async ({
  page,
  browser,
}) => {
  await signIn(page)
  const sessionCookies = await page.context().cookies()
  const replayHeaders = { Accept: 'application/json', Origin: spaOrigin, Referer: `${spaOrigin}/` }

  // Control: while the session is live, a copy of its cookies is authenticated.
  const replay = await browser.newContext()
  await replay.addCookies(sessionCookies)
  expect((await replay.request.get('/api/user', { headers: replayHeaders })).status()).toBe(200)

  await page.getByRole('button', { name: 'Sign out' }).click()

  await expect(page).toHaveURL(/\/login$/)
  expect((await page.request.get('/api/user')).status()).toBe(401)

  // After logout the same cookies must no longer authenticate: the session was invalidated.
  await replay.clearCookies()
  await replay.addCookies(sessionCookies)
  expect((await replay.request.get('/api/user', { headers: replayHeaders })).status()).toBe(401)
  await replay.close()
})

test('CSRF protection rejects state-changing requests without a valid token', async ({
  playwright,
}) => {
  const { email, password } = demoCredentials()
  const api = await playwright.request.newContext({ baseURL: spaOrigin })

  // First-party origin but no XSRF token (and no same-origin browser fetch metadata).
  const withoutToken = await api.post('/api/auth/login', {
    headers: { Accept: 'application/json', Origin: spaOrigin },
    data: { email, password },
  })
  expect(withoutToken.status()).toBe(419)

  // Control: the same request with the token from /sanctum/csrf-cookie passes the CSRF check.
  await api.get('/sanctum/csrf-cookie', { headers: { Origin: spaOrigin } })
  const xsrf = (await api.storageState()).cookies.find((c) => c.name === 'XSRF-TOKEN')
  expect(xsrf).toBeDefined()
  const withToken = await api.post('/api/auth/login', {
    headers: {
      Accept: 'application/json',
      Origin: spaOrigin,
      'X-XSRF-TOKEN': decodeURIComponent(xsrf?.value ?? ''),
    },
    data: { email, password: 'definitely-not-the-password' },
  })
  expect(withToken.status()).toBe(422)

  await api.dispose()
})

test('repeated failed sign-ins are rate limited', async ({ page }) => {
  // A separate account name so the demo user's own limit is untouched.
  const email = 'rate-limit-probe@example.test'
  await page.goto('/login')

  for (let attempt = 1; attempt <= 5; attempt++) {
    const response = page.waitForResponse((r) => r.url().endsWith('/api/auth/login'))
    await submitLogin(page, email, `wrong-password-${String(attempt)}`)
    expect((await response).status()).toBe(422)
  }

  const blocked = page.waitForResponse((r) => r.url().endsWith('/api/auth/login'))
  await submitLogin(page, email, 'wrong-password-6')
  expect((await blocked).status()).toBe(429)
  await expect(page.getByRole('alert')).toContainText('Too many sign-in attempts')
})
