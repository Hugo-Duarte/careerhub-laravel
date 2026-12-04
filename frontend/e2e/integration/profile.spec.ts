import { expect, test } from '@playwright/test'
import { resetBackendDatabase } from './backend.ts'
import { signIn } from './support.ts'

test('a signed-in user creates, reloads and edits their professional profile', async ({ page }) => {
  // The demo user must start without a profile, whichever specs ran before.
  resetBackendDatabase()
  await signIn(page)

  await page.getByRole('link', { name: 'Profile' }).click()
  await expect(page.getByText('You have not created a professional profile yet.')).toBeVisible()
  await page.getByRole('link', { name: 'Create your profile' }).click()

  await page.getByLabel('Professional headline').fill('E2E platform engineer')
  await page.getByLabel('Current role').fill('Engineer')
  await page.getByRole('button', { name: 'Add skill' }).click()
  await page.getByLabel('Skill 1 name').fill('PostgreSQL')
  await page.getByLabel('Skill 1 category').selectOption({ label: 'Database' })
  await page.getByLabel('Skill 1 years of experience').fill('4')
  await page.getByRole('button', { name: 'Add employment' }).click()
  await page.getByLabel('Employment 1 employer').fill('Example Ltd (fictional)')
  await page.getByLabel('Employment 1 job title').fill('Engineer')
  await page.getByLabel('Employment 1 start month').fill('2021-04')
  await page.getByLabel('Employment 1 responsibilities').fill('Run the database\nReview schemas')
  await page.getByLabel('Target roles').fill('Staff Engineer')
  await page.getByRole('checkbox', { name: 'Permanent' }).check()
  await page.getByRole('checkbox', { name: 'Remote' }).check()
  await page.getByLabel('Minimum annual salary (£)').fill('60000')

  const created = page.waitForResponse(
    (response) => response.url().endsWith('/api/profile') && response.request().method() === 'POST',
  )
  await page.getByRole('button', { name: 'Create profile' }).click()
  expect((await created).status()).toBe(201)
  await expect(page).toHaveURL(/\/profile$/)

  await page.reload()

  await expect(page.getByText('E2E platform engineer')).toBeVisible()
  await expect(page.getByRole('region', { name: 'Skills' })).toContainText('PostgreSQL (4 yrs)')
  await expect(page.getByRole('region', { name: 'Employment history' })).toContainText(
    'Review schemas',
  )
  await expect(page.getByRole('region', { name: 'Job preferences' })).toContainText('From £60,000')

  await page.getByRole('link', { name: 'Edit profile' }).click()
  await page.getByLabel('Professional headline').fill('E2E staff engineer')
  await page.getByRole('button', { name: 'Remove employment 1' }).click()

  const updated = page.waitForResponse(
    (response) => response.url().endsWith('/api/profile') && response.request().method() === 'PUT',
  )
  await page.getByRole('button', { name: 'Save changes' }).click()
  expect((await updated).status()).toBe(200)
  await expect(page).toHaveURL(/\/profile$/)

  await page.reload()

  await expect(page.getByText('E2E staff engineer')).toBeVisible()
  await expect(page.getByText('No employment history added yet.')).toBeVisible()
})

test('profile endpoints reject unauthenticated requests', async ({ request }) => {
  const headers = { Accept: 'application/json' }

  expect((await request.get('/api/profile', { headers })).status()).toBe(401)
  expect((await request.post('/api/profile', { headers, data: {} })).status()).toBe(401)
  expect((await request.put('/api/profile', { headers, data: {} })).status()).toBe(401)
})
