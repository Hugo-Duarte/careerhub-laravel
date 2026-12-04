import { expect, test, type Page } from '@playwright/test'
import { signIn } from './support.ts'

/** Creates or replaces the demo user's preferences, whatever earlier specs left behind. */
async function savePreferences(page: Page, minimumSalary: string) {
  await page.goto('/profile/edit')
  await page.getByLabel('Professional headline').fill('E2E data engineer')
  await page.getByLabel('Target roles').fill('Data Engineer')
  await page.getByRole('checkbox', { name: 'Permanent' }).check()
  for (const arrangement of ['Remote', 'Hybrid', 'On-site']) {
    await page.getByRole('checkbox', { name: arrangement }).uncheck()
  }
  await page.getByLabel('Minimum annual salary (£)').fill(minimumSalary)
  await page.getByLabel('Maximum annual salary (£)').fill('')
  await page.getByRole('button', { name: /^(Create profile|Save changes)$/ }).click()
  await expect(page).toHaveURL(/\/profile$/)
}

test('a saved job is assessed against the current profile preferences through the real backend', async ({
  page,
}) => {
  await signIn(page)
  await savePreferences(page, '50000')

  await page.goto('/saved-jobs/new')
  await page.getByLabel('Job title').fill('E2E Senior Data Engineer (suitability, fictional)')
  await page.getByLabel('Contract type').selectOption({ label: 'Permanent' })
  await page.getByLabel('Minimum salary').fill('45000')
  await page.getByLabel('Maximum salary').fill('55000')
  await page.getByRole('button', { name: 'Save job' }).click()

  const panel = page.getByRole('region', { name: 'Suitability' })
  await expect(panel).toContainText('Matches your preferences')
  await expect(panel.getByRole('listitem')).toHaveText([
    /Contract type\s*Match/,
    /Salary\s*Match.*annual maximum of £55,000 meets your minimum of £50,000/,
    /Target role\s*Match.*"Data Engineer"/,
  ])

  await savePreferences(page, '60000')
  await page.getByRole('link', { name: 'Saved jobs', exact: true }).click()
  await page
    .getByRole('link', { name: 'E2E Senior Data Engineer (suitability, fictional)' })
    .click()

  await expect(panel).toContainText('Does not match your preferences')
  await expect(panel).toContainText(
    'The advertised annual maximum of £55,000 is below your minimum of £60,000.',
  )
})

test('the suitability endpoint rejects unauthenticated requests', async ({ request }) => {
  const response = await request.get('/api/saved-jobs/1/suitability', {
    headers: { Accept: 'application/json' },
  })

  expect(response.status()).toBe(401)
})
