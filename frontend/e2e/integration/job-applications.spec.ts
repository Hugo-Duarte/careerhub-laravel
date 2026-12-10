import { expect, test } from '@playwright/test'
import { signIn } from './support.ts'

const title = 'E2E Application Tracking Engineer (fictional)'

test('an application is tracked, updated, listed and removed with its saved job through the real backend', async ({
  page,
}) => {
  await signIn(page)
  await page.goto('/saved-jobs/new')
  await page.getByLabel('Job title').fill(title)
  await page.getByRole('button', { name: 'Save job' }).click()

  const panel = page.getByRole('region', { name: 'Application' })
  await panel.getByRole('button', { name: 'Track application' }).click()
  await panel.getByRole('button', { name: 'Track application' }).click()
  await expect(panel.getByLabel('Date applied')).toHaveAccessibleDescription(
    /An application date is required unless the application is being prepared\./,
  )
  await panel.getByLabel('Date applied').fill('2026-12-01')
  await panel.getByLabel('Follow-up date').fill('2026-11-30')
  await panel.getByRole('button', { name: 'Track application' }).click()
  await expect(panel.getByLabel('Follow-up date')).toHaveAccessibleDescription(
    /The follow-up date cannot be before the application date\./,
  )
  await panel.getByLabel('Follow-up date').fill('2099-01-15')
  await panel.getByRole('button', { name: 'Track application' }).click()
  await expect(panel.getByRole('button', { name: 'Edit application' })).toBeVisible()

  await panel.getByRole('button', { name: 'Edit application' }).click()
  await panel.getByLabel('Status').selectOption({ label: 'Offer received' })
  await panel.getByRole('button', { name: 'Save application' }).click()
  await expect(panel).toContainText('Offer received')

  await page.getByRole('link', { name: 'Applications', exact: true }).click()
  await page.getByLabel('Status').selectOption({ label: 'Offer received' })
  const card = page.getByRole('article').filter({ hasText: title })
  await expect(card).toContainText('Offer received')
  await expect(card).toContainText('Applied 1 Dec 2026 · Follow up 15 Jan 2099')

  await card.getByRole('link', { name: title }).click()
  await page.getByRole('button', { name: 'Remove from saved jobs' }).click()
  await expect(
    page.getByText(
      'The application you are tracking for this job, with its status, dates and notes, will be deleted too.',
    ),
  ).toBeVisible()
  await page.getByRole('button', { name: 'Remove', exact: true }).click()
  await expect(page).toHaveURL(/\/saved-jobs$/)

  await page.getByRole('link', { name: 'Applications', exact: true }).click()
  await expect(page.getByRole('link', { name: title })).toHaveCount(0)
})

test('the application endpoints reject unauthenticated requests', async ({ request }) => {
  const headers = { Accept: 'application/json' }

  expect((await request.get('/api/job-applications', { headers })).status()).toBe(401)
  expect((await request.get('/api/saved-jobs/1/application', { headers })).status()).toBe(401)
})
