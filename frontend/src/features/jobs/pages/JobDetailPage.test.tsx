import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { delay, http, HttpResponse } from 'msw'
import { beforeEach, describe, expect, it } from 'vitest'
import { jobSearchResponse, testJob, testJobDetail, testSavedJob } from '../../../mocks/fixtures'
import { signedInHandlers } from '../../../mocks/handlers'
import { server } from '../../../mocks/server'
import { renderRoute } from '../../../test/render'
import type { JobDetailDto } from '../dtos/JobDto'
import { jobsQueryKey } from '../hooks/useJobs'

function serveJob(job: JobDetailDto) {
  server.use(http.get('/api/jobs/:jobId', () => HttpResponse.json({ data: job })))
}

describe('JobDetailPage', () => {
  beforeEach(() => {
    server.use(...signedInHandlers())
  })

  it('shows a loading state while the job is fetched', async () => {
    server.use(
      http.get('/api/jobs/:jobId', async () => {
        await delay('infinite')
        return HttpResponse.json({ data: testJobDetail })
      }),
    )
    renderRoute('/jobs/1001')

    expect(await screen.findByText('Loading job…')).toBeInTheDocument()
  })

  it('shows the job details with attribution and safe external links', async () => {
    renderRoute('/jobs/1001')

    expect(await screen.findByRole('heading', { name: testJobDetail.title })).toBeInTheDocument()
    expect(screen.getByText('Example Systems Ltd')).toBeInTheDocument()
    expect(screen.getByText('£45,000 – £55,000 per year')).toBeInTheDocument()
    expect(screen.getByText('Permanent')).toBeInTheDocument()
    expect(screen.getByText('Full-time')).toBeInTheDocument()
    expect(screen.getByText('1 Dec 2026')).toBeInTheDocument()
    const description = screen.getByRole('region', { name: 'Job description' })
    expect(description).toHaveTextContent('Join a small team.')
    expect(description).toHaveTextContent('• PostgreSQL')

    const listing = screen.getByRole('link', { name: 'View on Reed' })
    expect(listing).toHaveAttribute('href', testJobDetail.listing_url)
    expect(listing).toHaveAttribute('target', '_blank')
    expect(listing).toHaveAttribute('rel', 'noopener noreferrer nofollow')
    expect(screen.getByRole('link', { name: "Apply on the employer's site" })).toHaveAttribute(
      'href',
      testJobDetail.external_application_url,
    )
    expect(screen.getByText('Job listing provided by Reed.')).toBeInTheDocument()
  })

  it('shows missing details as unspecified rather than guessing', async () => {
    serveJob({
      ...testJobDetail,
      location: null,
      salary: {
        minimum: 18.5,
        maximum: null,
        currency: null,
        period: null,
        annual_minimum: null,
        annual_maximum: null,
      },
      contract_type: null,
      working_hours: null,
      posted_on: null,
      description: '',
    })
    renderRoute('/jobs/1001')

    expect(await screen.findByText('From 18.5')).toBeInTheDocument()
    expect(screen.getAllByText('Not specified')).toHaveLength(3)
    expect(screen.queryByText('Posted')).not.toBeInTheDocument()
    expect(screen.getByText('No description was provided.')).toBeInTheDocument()
  })

  it('renders a hostile description as inert text', async () => {
    serveJob({
      ...testJobDetail,
      description: '<img src=x onerror="alert(1)"><script>alert(2)</script>',
    })
    const { container } = renderRoute('/jobs/1001')

    const description = await screen.findByRole('region', { name: 'Job description' })
    expect(within(description).getByText(/<img src=x onerror/)).toBeInTheDocument()
    expect(container.querySelector('img, script')).toBeNull()
  })

  it.each(['javascript:alert(1)', 'http://www.reed.co.uk/jobs/1001', 'not a url'])(
    'does not link to %s',
    async (url) => {
      serveJob({ ...testJobDetail, listing_url: url, external_application_url: url })
      renderRoute('/jobs/1001')

      await screen.findByRole('heading', { name: testJobDetail.title })
      expect(screen.queryByRole('link', { name: 'View on Reed' })).not.toBeInTheDocument()
      expect(
        screen.queryByRole('link', { name: "Apply on the employer's site" }),
      ).not.toBeInTheDocument()
    },
  )

  it('says when the job is no longer available', async () => {
    renderRoute('/jobs/9999')

    expect(await screen.findByText('This job is no longer available.')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: '← Back to job search' })).toHaveAttribute(
      'href',
      '/jobs',
    )
  })

  it('shows an error with retry when the job cannot be loaded', async () => {
    const user = userEvent.setup()
    let calls = 0
    server.use(
      http.get('/api/jobs/:jobId', () => {
        calls += 1
        return calls === 1
          ? HttpResponse.json({ message: 'Unavailable.' }, { status: 503 })
          : HttpResponse.json({ data: testJobDetail })
      }),
    )
    renderRoute('/jobs/1001')

    expect(await screen.findByRole('alert')).toHaveTextContent('temporarily unavailable')
    await user.click(screen.getByRole('button', { name: 'Retry' }))

    expect(await screen.findByRole('heading', { name: testJobDetail.title })).toBeInTheDocument()
  })

  it('disables Retry while the provider asks to wait longer than the automatic retry allows', async () => {
    server.use(
      http.get('/api/jobs/:jobId', () =>
        HttpResponse.json(
          { message: 'Unavailable.' },
          { status: 503, headers: { 'Retry-After': '60' } },
        ),
      ),
    )
    renderRoute('/jobs/1001')

    expect(await screen.findByRole('alert')).toHaveTextContent('temporarily unavailable')
    expect(screen.getByRole('button', { name: 'Retry in 60 s' })).toBeDisabled()
  })

  it('returns to the same search results', async () => {
    const user = userEvent.setup()
    server.use(
      http.get('/api/jobs', () =>
        HttpResponse.json(jobSearchResponse([testJob], { page: 2, total: 30, total_pages: 2 })),
      ),
    )
    const { router } = renderRoute('/jobs?keywords=php&page=2')

    await user.click(await screen.findByRole('link', { name: testJob.title }))
    expect(await screen.findByText('Job listing provided by Reed.')).toBeInTheDocument()
    await user.click(await screen.findByRole('link', { name: '← Back to job search' }))

    expect(router.state.location.pathname).toBe('/jobs')
    expect(router.state.location.search).toBe('?keywords=php&page=2')
  })

  it('keeps a job fresh for five minutes and leaves cache removal to the default gcTime', async () => {
    const { queryClient } = renderRoute('/jobs/1001')
    await screen.findByText('Job listing provided by Reed.')

    const query = queryClient
      .getQueryCache()
      .find({ queryKey: [...jobsQueryKey, 'detail', '1001'] })
    expect(query?.observers[0]?.options.staleTime).toBe(5 * 60 * 1000)
    expect(query?.gcTime).toBe(5 * 60 * 1000)
  })

  it('reuses cached results and details when going back and forth', async () => {
    let searches = 0
    let detailRequests = 0
    server.use(
      http.get('/api/jobs', () => {
        searches += 1
        return HttpResponse.json(jobSearchResponse([testJob]))
      }),
      http.get('/api/jobs/:jobId', () => {
        detailRequests += 1
        return HttpResponse.json({ data: testJobDetail })
      }),
    )
    renderRoute('/jobs?keywords=php')
    const user = userEvent.setup()

    await user.click(await screen.findByRole('link', { name: testJob.title }))
    await screen.findByText('Job listing provided by Reed.')
    await user.click(screen.getByRole('link', { name: '← Back to job search' }))
    await user.click(await screen.findByRole('link', { name: testJob.title }))
    await screen.findByText('Job listing provided by Reed.')

    expect(searches).toBe(1)
    expect(detailRequests).toBe(1)
  })

  describe('saving the job', () => {
    it('saves the job by sending its source and id, then links to the saved job', async () => {
      const user = userEvent.setup()
      let body: unknown
      server.use(
        http.post('/api/saved-jobs/imports', async ({ request }) => {
          body = await request.json()
          return HttpResponse.json({ data: testSavedJob }, { status: 201 })
        }),
      )
      renderRoute('/jobs/1001')

      await user.click(await screen.findByRole('button', { name: 'Save job' }))

      expect(await screen.findByRole('link', { name: 'View saved job' })).toHaveAttribute(
        'href',
        '/saved-jobs/41',
      )
      expect(body).toEqual({ source: 'reed', job_id: '1001' })
    })

    it('says when the job is already saved', async () => {
      const user = userEvent.setup()
      server.use(
        http.post('/api/saved-jobs/imports', () =>
          HttpResponse.json({ message: 'This job is already saved.' }, { status: 409 }),
        ),
      )
      renderRoute('/jobs/1001')

      await user.click(await screen.findByRole('button', { name: 'Save job' }))

      expect(await screen.findByText(/This job is already in your/)).toBeInTheDocument()
      expect(screen.getByRole('link', { name: 'saved jobs' })).toHaveAttribute(
        'href',
        '/saved-jobs',
      )
    })

    it.each([
      [404, 'This job is no longer available, so it could not be saved.'],
      [429, 'Too many job requests in a short time. Please wait a minute and try again.'],
      [503, 'The job could not be fetched from the job site. Please try again shortly.'],
      [500, 'The job could not be saved. Please try again.'],
    ])('explains a %i response and lets the user try again', async (status, message) => {
      const user = userEvent.setup()
      server.use(
        http.post('/api/saved-jobs/imports', () =>
          HttpResponse.json({ message: 'Error.' }, { status }),
        ),
      )
      renderRoute('/jobs/1001')

      await user.click(await screen.findByRole('button', { name: 'Save job' }))

      expect(await screen.findByRole('alert')).toHaveTextContent(message)
      expect(screen.getByRole('button', { name: 'Save job' })).toBeEnabled()
    })
  })
})
