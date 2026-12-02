import { expect, test, type Page } from '@playwright/test'

// Authentication UI with the API mocked via page.route(); no backend required.

const testUser = { id: 1, name: 'Test User', email: 'test@example.test' }
const invalidCredentials = {
  message: 'These credentials do not match our records.',
  errors: { email: ['These credentials do not match our records.'] },
}

/** Simulates the Sanctum endpoints with an in-memory session flag. */
async function mockAuthApi(page: Page, options: { loginStatus?: number } = {}) {
  let signedIn = false

  await page.route('**/api/health', (route) =>
    route.fulfill({ json: { status: 'ok', database: 'ok' } }),
  )
  await page.route('**/sanctum/csrf-cookie', (route) => route.fulfill({ status: 204 }))
  await page.route('**/api/user', (route) =>
    signedIn
      ? route.fulfill({ json: { data: testUser } })
      : route.fulfill({ status: 401, json: { message: 'Unauthenticated.' } }),
  )
  await page.route('**/api/auth/login', async (route) => {
    const body = route.request().postDataJSON() as { email?: string; password?: string }
    const status = options.loginStatus ?? (body.password === 'correct-horse-battery' ? 200 : 422)
    if (status === 200) {
      signedIn = true
      await route.fulfill({ json: { data: testUser } })
      return
    }
    await route.fulfill({
      status,
      json: status === 422 ? invalidCredentials : { message: 'Too Many Attempts.' },
    })
  })
  await page.route('**/api/auth/logout', (route) => {
    signedIn = false
    return route.fulfill({ status: 204 })
  })
}

async function signIn(page: Page, password: string) {
  await page.getByLabel('Email address').fill('test@example.test')
  await page.getByLabel('Password').fill(password)
  await page.getByRole('button', { name: 'Sign in' }).click()
}

test('guests are redirected from the home page to the login page', async ({ page }) => {
  await mockAuthApi(page)

  await page.goto('/')

  await expect(page).toHaveURL(/\/login$/)
  await expect(page.getByRole('heading', { name: 'Sign in to CareerHub' })).toBeVisible()
})

test('signing in shows the home page and signing out returns to login', async ({ page }) => {
  await mockAuthApi(page)
  await page.goto('/login')

  await signIn(page, 'correct-horse-battery')

  await expect(page).toHaveURL(/\/$/)
  await expect(page.getByText('Signed in as')).toContainText('Test User')

  await page.getByRole('button', { name: 'Sign out' }).click()

  await expect(page).toHaveURL(/\/login$/)
})

test('invalid credentials show the generic error', async ({ page }) => {
  await mockAuthApi(page)
  await page.goto('/login')

  await signIn(page, 'wrong-password')

  await expect(page.getByRole('alert')).toHaveText('These credentials do not match our records.')
  await expect(page).toHaveURL(/\/login$/)
})

test('rate limiting is explained to the user', async ({ page }) => {
  await mockAuthApi(page, { loginStatus: 429 })
  await page.goto('/login')

  await signIn(page, 'correct-horse-battery')

  await expect(page.getByRole('alert')).toContainText('Too many sign-in attempts')
})
