import { expect, test } from '@playwright/test'
import { signIn } from './support.ts'

test('a signed-in user searches, pages and opens a job through the real backend adapter', async ({
  page,
}) => {
  await signIn(page)

  await page.getByRole('link', { name: 'Jobs' }).click()
  await page.getByLabel('Keywords').fill('integration')
  await page.getByLabel('Location').fill('Testford')
  await page.getByRole('button', { name: 'Search jobs' }).click()

  await expect(page.getByText('30 jobs found')).toBeVisible()
  await expect(
    page.getByRole('link', { name: 'Synthetic Integration Engineer 1', exact: true }),
  ).toBeVisible()
  await expect(page.getByText('£50,000 – £60,000.50').first()).toBeVisible()

  await page.getByRole('button', { name: 'Next page' }).click()
  await expect(page.getByText('Page 2 of 2')).toBeVisible()
  await expect(page.getByRole('listitem')).toHaveCount(5)

  await page.getByRole('link', { name: 'Synthetic Integration Engineer 30' }).click()
  await expect(
    page.getByRole('heading', { name: 'Synthetic Integration Engineer 30' }),
  ).toBeVisible()
  await expect(page.getByText('£50,000 – £60,000.50 per year')).toBeVisible()
  const description = page.getByRole('region', { name: 'Job description' })
  await expect(description).toContainText('Work on synthetic integrations.')
  await expect(description).toContainText('• PostgreSQL')
  await expect(description).not.toContainText('alert')
  await expect(page.getByRole('link', { name: 'View on Reed' })).toHaveAttribute(
    'href',
    'https://www.reed.co.uk/jobs/synthetic-integration-engineer/5030',
  )
})

test('an empty search and an unavailable job are reported clearly', async ({ page }) => {
  await signIn(page)

  await page.goto('/jobs?keywords=nothing')
  await expect(page.getByText('No jobs match your search. Try broader criteria.')).toBeVisible()

  await page.goto('/jobs/4999')
  await expect(page.getByText('This job is no longer available.')).toBeVisible()
})
