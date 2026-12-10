import { expect, test, type Page, type Route } from '@playwright/test'

const testUser = { id: 1, name: 'Test User', email: 'test@example.test' }

const providerJob = {
  id: '1001',
  title: 'Fictional Backend Engineer',
  employer_name: 'Example Systems Ltd',
  location: 'Testford',
  salary: {
    minimum: 45000,
    maximum: 55000,
    currency: 'GBP',
    period: 'year',
    annual_minimum: 45000,
    annual_maximum: 55000,
  },
  posted_on: '2026-12-01',
  expires_on: '2026-12-31',
  description: 'Build reliable services.',
  contract_type: 'permanent',
  working_hours: 'full_time',
  listing_url: 'https://www.reed.co.uk/jobs/fictional-backend-engineer/1001',
  external_application_url: null,
  source: 'reed',
  source_name: 'Reed',
}

type SavedJob = Record<string, unknown> & { id: number }

/** The API returns a manual salary with annual figures, which are null when not derived. */
function asSavedJobFields(request: Record<string, unknown>): Record<string, unknown> {
  const salary = request.salary as Record<string, unknown> | null
  return {
    ...request,
    salary: salary === null ? null : { ...salary, annual_minimum: null, annual_maximum: null },
  }
}

async function mockSignedInApi(page: Page) {
  const savedJobs: SavedJob[] = []
  let nextId = 41

  const sourceNames: Record<string, string> = { manual: 'Manual entry', reed: 'Reed' }
  function store(
    fields: Record<string, unknown>,
    source: string,
    providerJobId: string | null,
  ): SavedJob {
    const job: SavedJob = {
      posted_on: null,
      external_application_url: null,
      captured_at: source === 'manual' ? null : '2026-12-03T10:15:00Z',
      saved_at: '2026-12-03T10:15:00Z',
      ...fields,
      id: nextId++,
      source,
      source_name: sourceNames[source],
      provider_job_id: providerJobId,
      is_editable: source === 'manual',
    }
    savedJobs.unshift(job)
    return job
  }
  function summaries() {
    const summaryFields = [
      'id',
      'source',
      'source_name',
      'provider_job_id',
      'title',
      'employer_name',
      'location',
      'salary',
      'expires_on',
      'contract_type',
      'working_hours',
      'saved_at',
    ]
    return savedJobs.map((job) =>
      Object.fromEntries(summaryFields.map((field) => [field, job[field] ?? null])),
    )
  }

  await page.route('**/api/health', (route) =>
    route.fulfill({ json: { status: 'ok', database: 'ok' } }),
  )
  await page.route('**/api/user', (route) => route.fulfill({ json: { data: testUser } }))
  await page.route('**/api/jobs/*', (route) => route.fulfill({ json: { data: providerJob } }))
  await page.route('**/api/saved-jobs/*/application', (route) =>
    route.fulfill({
      status: 404,
      json: { message: 'No application is being tracked for this job.' },
    }),
  )
  await page.route('**/api/saved-jobs/*/suitability', (route) =>
    route.fulfill({
      status: 409,
      json: { message: 'Create a professional profile to assess job suitability.' },
    }),
  )
  await page.route('**/api/saved-jobs/imports', async (route) => {
    if (savedJobs.some((job) => job.source === 'reed')) {
      await route.fulfill({ status: 409, json: { message: 'This job is already saved.' } })
      return
    }
    await route.fulfill({
      status: 201,
      json: { data: store(providerJob, providerJob.source, providerJob.id) },
    })
  })
  await page.route(/\/api\/saved-jobs(\?.*)?$/, async (route) => {
    if (route.request().method() === 'POST') {
      const fields = asSavedJobFields(route.request().postDataJSON() as Record<string, unknown>)
      await route.fulfill({ status: 201, json: { data: store(fields, 'manual', null) } })
      return
    }
    await route.fulfill({
      json: {
        data: summaries(),
        meta: { page: 1, per_page: 25, total: savedJobs.length, total_pages: 1 },
      },
    })
  })
  await page.route(/\/api\/saved-jobs\/\d+$/, async (route: Route) => {
    const id = Number(new URL(route.request().url()).pathname.split('/').pop())
    const index = savedJobs.findIndex((job) => job.id === id)
    if (index === -1) {
      await route.fulfill({ status: 404, json: { message: 'Saved job not found.' } })
      return
    }
    const method = route.request().method()
    if (method === 'DELETE') {
      savedJobs.splice(index, 1)
      await route.fulfill({ status: 204 })
      return
    }
    if (method === 'PUT') {
      const fields = asSavedJobFields(route.request().postDataJSON() as Record<string, unknown>)
      savedJobs[index] = { ...savedJobs[index], ...fields, id }
    }
    await route.fulfill({ json: { data: savedJobs[index] } })
  })
}

test('saving a job from search, adding a manual job, editing and removing it', async ({ page }) => {
  await mockSignedInApi(page)
  await page.goto('/jobs/1001')

  await page.getByRole('button', { name: 'Save job' }).click()
  await page.getByRole('link', { name: 'View saved job' }).click()
  await expect(page).toHaveURL(/\/saved-jobs\/41$/)
  await expect(page.getByText(/A copy of this listing taken from Reed/)).toBeVisible()
  await expect(page.getByRole('link', { name: 'Edit', exact: true })).toHaveCount(0)
  await expect(
    page
      .getByRole('region', { name: 'Suitability' })
      .getByRole('link', { name: 'Create your professional profile' }),
  ).toBeVisible()

  await page.goto('/jobs/1001')
  await page.getByRole('button', { name: 'Save job' }).click()
  await expect(page.getByText(/This job is already in your/)).toBeVisible()

  await page.getByRole('link', { name: 'Saved jobs', exact: true }).click()
  await expect(page.getByText('1 saved job')).toBeVisible()
  await page.getByRole('link', { name: 'Add a job' }).click()
  await page.getByLabel('Job title').fill('Fictional Data Engineer')
  await page.getByLabel('Minimum salary').fill('50000')
  await page.getByRole('button', { name: 'Save job' }).click()

  await expect(page).toHaveURL(/\/saved-jobs\/42$/)
  await expect(page.getByRole('heading', { name: 'Fictional Data Engineer' })).toBeVisible()
  await page.getByRole('link', { name: 'Edit', exact: true }).click()
  await page.getByLabel('Job title').fill('Fictional Senior Data Engineer')
  await page.getByRole('button', { name: 'Save changes' }).click()
  await expect(page.getByRole('heading', { name: 'Fictional Senior Data Engineer' })).toBeVisible()

  await page.getByRole('button', { name: 'Remove from saved jobs' }).click()
  await page.getByRole('button', { name: 'Remove', exact: true }).click()
  await expect(page).toHaveURL(/\/saved-jobs$/)
  await expect(page.getByText('1 saved job')).toBeVisible()
  await expect(page.getByRole('link', { name: 'Fictional Backend Engineer' })).toBeVisible()
})
