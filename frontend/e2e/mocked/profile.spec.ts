import { expect, test, type Page } from '@playwright/test'

const demoUser = { id: 1, name: 'Demo User', email: 'demo@example.test' }

async function mockSignedInApi(page: Page) {
  let profile: unknown = null

  await page.route('**/api/health', (route) =>
    route.fulfill({ json: { status: 'ok', database: 'ok' } }),
  )
  await page.route('**/api/user', (route) => route.fulfill({ json: { data: demoUser } }))
  await page.route('**/api/profile', async (route) => {
    const method = route.request().method()
    if (method === 'GET') {
      await (profile === null
        ? route.fulfill({ status: 404, json: { message: 'None.' } })
        : route.fulfill({ json: { data: profile } }))
      return
    }
    profile = route.request().postDataJSON()
    await route.fulfill({ status: method === 'POST' ? 201 : 200, json: { data: profile } })
  })
}

test('creating, viewing and editing a profile', async ({ page }) => {
  await mockSignedInApi(page)
  await page.goto('/')

  await page.getByRole('link', { name: 'Profile' }).click()
  await page.getByRole('link', { name: 'Create your profile' }).click()

  await page.getByLabel('Professional headline').fill('Platform engineer')
  await page.getByRole('button', { name: 'Add skill' }).click()
  await page.getByLabel('Skill 1 name').fill('Go')
  await page.getByLabel('Skill 1 category').selectOption({ label: 'Programming language' })
  await page.getByRole('checkbox', { name: 'Hybrid' }).check()
  await page.getByRole('button', { name: 'Create profile' }).click()

  await expect(page).toHaveURL(/\/profile$/)
  await expect(page.getByText('Platform engineer')).toBeVisible()
  await expect(page.getByRole('region', { name: 'Job preferences' })).toContainText('Hybrid')

  await page.getByRole('link', { name: 'Edit profile' }).click()
  await expect(page.getByLabel('Professional headline')).toHaveValue('Platform engineer')
  await page.getByLabel('Professional headline').fill('Lead platform engineer')
  await page.getByRole('button', { name: 'Save changes' }).click()

  await expect(page).toHaveURL(/\/profile$/)
  await expect(page.getByText('Lead platform engineer')).toBeVisible()
})
