import { expect, test, type Page } from '@playwright/test'

const testUser = { id: 1, name: 'Test User', email: 'test@example.test' }

const savedJob = {
  id: 42,
  source: 'manual',
  source_name: 'Manual entry',
  provider_job_id: null,
  title: 'Fictional Platform Engineer',
  employer_name: 'Example Systems Ltd',
  location: 'Testford',
  salary: null,
  posted_on: null,
  expires_on: null,
  description: null,
  contract_type: null,
  working_hours: null,
  listing_url: null,
  external_application_url: null,
  is_editable: true,
  captured_at: null,
  saved_at: '2026-12-03T10:15:00Z',
}

type Application = Record<string, unknown> & { id: number; version: number; status: string }

/** A stateful mock of the application endpoints for the one saved job. */
async function mockSignedInApi(page: Page) {
  let application: Application | null = null
  let nextId = 1

  await page.route('**/api/health', (route) =>
    route.fulfill({ json: { status: 'ok', database: 'ok' } }),
  )
  await page.route('**/api/user', (route) => route.fulfill({ json: { data: testUser } }))
  await page.route('**/api/saved-jobs/42', (route) => route.fulfill({ json: { data: savedJob } }))
  await page.route('**/api/saved-jobs/42/suitability', (route) =>
    route.fulfill({
      status: 409,
      json: { message: 'Create a professional profile to assess job suitability.' },
    }),
  )
  await page.route('**/api/saved-jobs/42/application', async (route) => {
    const method = route.request().method()
    if (method === 'DELETE') {
      application = null
      await route.fulfill({ status: 204 })
      return
    }
    if (method === 'POST' || method === 'PUT') {
      const { id, version, ...fields } = route.request().postDataJSON() as Record<string, unknown>
      if (method === 'PUT' && (id !== application?.id || version !== application?.version)) {
        await route.fulfill({ status: 409, json: { message: 'Changed.' } })
        return
      }
      application = {
        ...fields,
        id: application?.id ?? nextId++,
        saved_job_id: 42,
        status: String(fields.status),
        version: application === null ? 1 : application.version + 1,
        created_at: '2026-12-10T10:00:00Z',
        updated_at: '2026-12-10T10:00:00Z',
      }
      await route.fulfill({ status: method === 'POST' ? 201 : 200, json: { data: application } })
      return
    }
    await route.fulfill(
      application === null
        ? { status: 404, json: { message: 'No application is being tracked for this job.' } }
        : { json: { data: application } },
    )
  })
  await page.route('**/api/job-applications?*', async (route) => {
    const status = new URL(route.request().url()).searchParams.get('status')
    const items =
      application !== null && (status === null || status === application.status)
        ? [
            {
              ...application,
              job: {
                id: 42,
                title: savedJob.title,
                employer_name: savedJob.employer_name,
                location: savedJob.location,
                source_name: savedJob.source_name,
              },
            },
          ]
        : []
    await route.fulfill({
      json: {
        data: items,
        meta: { page: 1, per_page: 25, total: items.length, total_pages: 1 },
      },
    })
  })
}

test('tracking, updating, listing and stopping an application for a saved job', async ({
  page,
}) => {
  await mockSignedInApi(page)
  await page.goto('/saved-jobs/42')

  const panel = page.getByRole('region', { name: 'Application' })
  await expect(panel).toContainText('You are not tracking an application for this job.')
  await panel.getByRole('button', { name: 'Track application' }).click()
  await panel.getByLabel('Date applied').fill('2026-12-01')
  await panel.getByLabel('Notes').fill('Applied through the careers site.')
  await panel.getByRole('button', { name: 'Track application' }).click()
  await expect(panel).toContainText('Applied through the careers site.')

  await panel.getByRole('button', { name: 'Edit application' }).click()
  await panel.getByLabel('Status').selectOption({ label: 'Interviewing' })
  await panel.getByRole('button', { name: 'Save application' }).click()
  await expect(panel.getByRole('definition').first()).toHaveText('Interviewing')

  await page.getByRole('link', { name: 'Applications', exact: true }).click()
  await expect(page.getByText('1 application')).toBeVisible()
  await expect(page.getByRole('article')).toContainText('InterviewingApplied 1 Dec 2026')
  await page.getByLabel('Status').selectOption({ label: 'Rejected' })
  await expect(page.getByText('No applications have this status.')).toBeVisible()
  await page.getByLabel('Status').selectOption({ label: 'All statuses' })
  await page.getByRole('link', { name: 'Fictional Platform Engineer' }).click()

  await expect(page).toHaveURL(/\/saved-jobs\/42$/)
  await panel.getByRole('button', { name: 'Stop tracking' }).click()
  await panel.getByRole('button', { name: 'Stop tracking' }).click()
  await expect(panel).toContainText('You are not tracking an application for this job.')
})
