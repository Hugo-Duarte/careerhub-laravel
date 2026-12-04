import { expect, test } from '@playwright/test'
import { signIn } from './support.ts'

test('a signed-in user saves a job from search and manages a manual job through the real backend', async ({
  page,
}) => {
  await signIn(page)

  await page.goto('/jobs/5003')
  await expect(page.getByRole('heading', { name: 'Integration Engineer 3' })).toBeVisible()
  await page.getByRole('button', { name: 'Save job' }).click()
  await page.getByRole('link', { name: 'View saved job' }).click()

  await expect(page.getByRole('heading', { name: 'Integration Engineer 3' })).toBeVisible()
  await expect(page.getByText(/A copy of this listing taken from Reed/)).toBeVisible()
  await expect(page.getByText('£50,000 – £60,000.50 per year')).toBeVisible()
  const description = page.getByRole('region', { name: 'Job description' })
  await expect(description).toContainText('• PostgreSQL')
  await expect(description).not.toContainText('alert')
  await expect(page.getByRole('link', { name: 'Edit', exact: true })).toHaveCount(0)

  await page.goto('/jobs/5003')
  await page.getByRole('button', { name: 'Save job' }).click()
  await expect(page.getByText(/This job is already in your/)).toBeVisible()

  await page.getByRole('link', { name: 'Saved jobs', exact: true }).click()
  await page.getByRole('link', { name: 'Add a job' }).click()
  await page.getByLabel('Job title').fill('E2E Data Engineer (fictional)')
  await page.getByLabel('Minimum salary').fill('60000')
  await page.getByLabel('Maximum salary').fill('50000')
  await page.getByRole('button', { name: 'Save job' }).click()
  await expect(page.getByLabel('Maximum salary')).toHaveAccessibleDescription(
    'The maximum salary must be at least the minimum salary.',
  )

  await page.getByLabel('Maximum salary').fill('70000')
  await page.getByRole('button', { name: 'Save job' }).click()
  await expect(page.getByRole('heading', { name: 'E2E Data Engineer (fictional)' })).toBeVisible()
  await expect(page.getByText('£60,000 – £70,000 per year')).toBeVisible()

  await page.reload()
  await page.getByRole('link', { name: 'Edit', exact: true }).click()
  await page.getByLabel('Job title').fill('E2E Senior Data Engineer (fictional)')
  await page.getByRole('button', { name: 'Save changes' }).click()
  await expect(
    page.getByRole('heading', { name: 'E2E Senior Data Engineer (fictional)' }),
  ).toBeVisible()

  await page.getByRole('link', { name: '← Back to saved jobs' }).click()
  await expect(page.getByText('2 saved jobs')).toBeVisible()

  await page.getByRole('link', { name: 'E2E Senior Data Engineer (fictional)' }).click()
  await page.getByRole('button', { name: 'Remove from saved jobs' }).click()
  await page.getByRole('button', { name: 'Remove', exact: true }).click()
  await expect(page).toHaveURL(/\/saved-jobs$/)
  await expect(page.getByText('1 saved job')).toBeVisible()
})

test('saved job endpoints reject unauthenticated requests', async ({ request }) => {
  const headers = { Accept: 'application/json' }

  expect((await request.get('/api/saved-jobs', { headers })).status()).toBe(401)
  expect((await request.post('/api/saved-jobs', { headers, data: {} })).status()).toBe(401)
  expect((await request.post('/api/saved-jobs/imports', { headers, data: {} })).status()).toBe(401)
  expect((await request.get('/api/saved-jobs/1', { headers })).status()).toBe(401)
  expect((await request.put('/api/saved-jobs/1', { headers, data: {} })).status()).toBe(401)
  expect((await request.delete('/api/saved-jobs/1', { headers })).status()).toBe(401)
})
