import { expect, test, type Page } from '@playwright/test'

const testUser = { id: 1, name: 'Test User', email: 'test@example.test' }

function mockJob(id: number) {
  return {
    id: String(id),
    title: `Engineering role ${String(id)}`,
    employer_name: 'Example Systems Ltd',
    location: 'Testford',
    salary: {
      minimum: 45000,
      maximum: 55000,
      currency: 'GBP',
      period: null,
      annual_minimum: null,
      annual_maximum: null,
    },
    posted_on: '2026-12-01',
    expires_on: '2026-12-31',
    summary: 'Build reliable services.',
    listing_url: `https://www.reed.co.uk/jobs/engineering-role/${String(id)}`,
    source: 'reed',
  }
}

async function mockSignedInApi(page: Page) {
  await page.route('**/api/health', (route) =>
    route.fulfill({ json: { status: 'ok', database: 'ok' } }),
  )
  await page.route('**/api/user', (route) => route.fulfill({ json: { data: testUser } }))
  await page.route('**/api/jobs?*', async (route) => {
    const currentPage = Number(new URL(route.request().url()).searchParams.get('page') ?? '1')
    await route.fulfill({
      json: {
        data: [mockJob(currentPage * 10 + 1), mockJob(currentPage * 10 + 2)],
        meta: { page: currentPage, per_page: 25, total: 30, total_pages: 2 },
      },
    })
  })
  await page.route('**/api/jobs/*', async (route) => {
    const id = new URL(route.request().url()).pathname.split('/').pop() ?? ''
    await route.fulfill({
      json: {
        data: {
          ...mockJob(Number(id)),
          summary: undefined,
          description: 'An engineering role.\n\n• Build things',
          contract_type: 'permanent',
          working_hours: 'full_time',
          external_application_url: null,
          source_name: 'Reed',
        },
      },
    })
  })
}

test('searching, paging and opening a job', async ({ page }) => {
  await mockSignedInApi(page)
  await page.goto('/')

  await page.getByRole('link', { name: 'Jobs', exact: true }).click()
  await expect(page).toHaveTitle('Find jobs · CareerHub')
  await expect(page.getByRole('link', { name: 'Jobs', exact: true })).toHaveAttribute(
    'aria-current',
    'page',
  )
  await page.getByLabel('Keywords').fill('engineer')
  await page.getByRole('checkbox', { name: 'Permanent' }).check()
  await page.getByRole('button', { name: 'Search jobs' }).click()

  await expect(page.getByText('30 jobs found')).toBeVisible()
  await expect(page.getByRole('link', { name: 'Engineering role 11' })).toBeVisible()

  await page.getByRole('button', { name: 'Next page' }).click()
  await expect(page.getByRole('link', { name: 'Engineering role 21' })).toBeVisible()
  await expect(page).toHaveURL(/\/jobs\?keywords=engineer&contract_types=permanent&page=2$/)

  await page.getByRole('link', { name: 'Engineering role 22' }).click()
  await expect(page.getByRole('heading', { name: 'Engineering role 22' })).toBeVisible()
  await expect(page).toHaveTitle('Engineering role 22 · CareerHub')
  await expect(page.getByRole('link', { name: 'View on Reed' })).toHaveAttribute(
    'href',
    'https://www.reed.co.uk/jobs/engineering-role/22',
  )

  await page.getByRole('link', { name: '← Back to job search' }).click()
  await expect(page.getByRole('link', { name: 'Engineering role 21' })).toBeVisible()
  await expect(page.getByLabel('Keywords')).toHaveValue('engineer')
})
