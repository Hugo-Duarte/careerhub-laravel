import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { delay, http, HttpResponse } from 'msw'
import { beforeEach, describe, expect, it } from 'vitest'
import { jobSearchResponse, testJob, testUser } from '../../../mocks/fixtures'
import { signedInHandlers } from '../../../mocks/handlers'
import { server } from '../../../mocks/server'
import { renderRoute } from '../../../test/render'
import type { JobSummaryDto } from '../dtos/JobDto'
import { jobsQueryKey } from '../hooks/useJobs'

function recordSearches() {
  const searches: URLSearchParams[] = []
  server.use(
    http.get('/api/jobs', ({ request }) => {
      const params = new URL(request.url).searchParams
      searches.push(params)
      const page = Number(params.get('page') ?? '1')
      return HttpResponse.json(
        jobSearchResponse(
          [{ ...testJob, id: String(page), title: `Engineering role ${String(page)}` }],
          {
            page,
            total: 60,
            total_pages: 3,
          },
        ),
      )
    }),
  )
  return searches
}

describe('JobSearchPage', () => {
  beforeEach(() => {
    server.use(...signedInHandlers())
  })

  it('invites the user to search before any criteria are given', async () => {
    const searches = recordSearches()
    renderRoute('/jobs')

    expect(
      await screen.findByText('Search by keywords or location to find jobs.'),
    ).toBeInTheDocument()
    expect(searches).toHaveLength(0)
  })

  it('requires keywords or a location', async () => {
    const user = userEvent.setup()
    const searches = recordSearches()
    renderRoute('/jobs')

    await user.click(await screen.findByRole('button', { name: 'Search jobs' }))

    expect(screen.getByRole('alert')).toHaveTextContent('Enter keywords or a location to search.')
    expect(searches).toHaveLength(0)
  })

  it('searches with the chosen filters and keeps them in the URL', async () => {
    const user = userEvent.setup()
    const searches = recordSearches()
    const { router } = renderRoute('/jobs')

    await user.type(await screen.findByLabelText('Keywords'), 'php')
    await user.type(screen.getByLabelText('Location'), 'Testford')
    await user.type(screen.getByLabelText('Distance (miles)'), '15')
    await user.type(screen.getByLabelText('Minimum salary'), '30000.50')
    await user.click(screen.getByRole('checkbox', { name: 'Contract' }))
    await user.click(screen.getByRole('checkbox', { name: 'Part-time' }))
    await user.click(screen.getByRole('button', { name: 'Search jobs' }))

    expect(await screen.findByText('60 jobs found')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Engineering role 1' })).toHaveAttribute(
      'href',
      '/jobs/1',
    )
    const sent = searches.at(-1)
    expect(sent?.get('keywords')).toBe('php')
    expect(sent?.get('location')).toBe('Testford')
    expect(sent?.get('distance_miles')).toBe('15')
    expect(sent?.get('salary_min')).toBe('30000.5')
    expect(sent?.getAll('contract_types[]')).toEqual(['contract'])
    expect(sent?.getAll('working_hours[]')).toEqual(['part_time'])
    expect(router.state.location.search).toBe(
      '?keywords=php&location=Testford&distance_miles=15&salary_min=30000.5&contract_types=contract&working_hours=part_time',
    )
  })

  it('restores a search from the URL and pages through the results', async () => {
    const user = userEvent.setup()
    const searches = recordSearches()
    const { router } = renderRoute('/jobs?keywords=php')

    expect(await screen.findByRole('link', { name: 'Engineering role 1' })).toBeInTheDocument()
    expect(screen.getByLabelText('Keywords')).toHaveValue('php')
    expect(screen.getByRole('button', { name: 'Previous page' })).toBeDisabled()

    await user.click(screen.getByRole('button', { name: 'Next page' }))

    expect(await screen.findByRole('link', { name: 'Engineering role 2' })).toBeInTheDocument()
    expect(screen.getByText('Page 2 of 3')).toBeInTheDocument()
    expect(searches.at(-1)?.get('page')).toBe('2')
    expect(router.state.location.search).toBe('?keywords=php&page=2')

    await user.click(screen.getByRole('button', { name: 'Next page' }))
    expect(await screen.findByRole('link', { name: 'Engineering role 3' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Next page' })).toBeDisabled()
  })

  it('shows a loading state while searching', async () => {
    server.use(
      http.get('/api/jobs', async () => {
        await delay('infinite')
        return HttpResponse.json(jobSearchResponse())
      }),
    )
    renderRoute('/jobs?keywords=php')

    expect(await screen.findByText('Searching for jobs…')).toBeInTheDocument()
  })

  it('says when nothing matches', async () => {
    server.use(http.get('/api/jobs', () => HttpResponse.json(jobSearchResponse([]))))
    renderRoute('/jobs?location=Testford')

    expect(
      await screen.findByText('No jobs match your search. Try broader criteria.'),
    ).toBeInTheDocument()
    expect(screen.queryByRole('navigation', { name: 'Pagination' })).not.toBeInTheDocument()
  })

  it('explains that search is unavailable and searches again on request', async () => {
    const user = userEvent.setup()
    let calls = 0
    server.use(
      http.get('/api/jobs', () => {
        calls += 1
        return calls === 1
          ? HttpResponse.json(
              { message: 'Job search is temporarily unavailable.' },
              { status: 503 },
            )
          : HttpResponse.json(jobSearchResponse())
      }),
    )
    renderRoute('/jobs?keywords=php')

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Job search is temporarily unavailable. Please try again shortly.',
    )
    expect(calls).toBe(1)
    expect(screen.queryByRole('button', { name: 'Retry' })).not.toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: 'Search jobs' }))

    expect(await screen.findByRole('link', { name: testJob.title })).toBeInTheDocument()
    expect(calls).toBe(2)
  })

  it('runs an unchanged search again when Search jobs is pressed', async () => {
    const user = userEvent.setup()
    let calls = 0
    server.use(
      http.get('/api/jobs', () => {
        calls += 1
        return HttpResponse.json(jobSearchResponse())
      }),
    )
    renderRoute('/jobs?keywords=php')
    expect(await screen.findByRole('link', { name: testJob.title })).toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: 'Search jobs' }))

    await waitFor(() => {
      expect(calls).toBe(2)
    })
  })

  it('disables Search jobs until the Retry-After period has passed', async () => {
    const user = userEvent.setup()
    let calls = 0
    server.use(
      http.get('/api/jobs', () => {
        calls += 1
        return calls === 1
          ? HttpResponse.json(
              { message: 'Too Many Attempts.' },
              { status: 429, headers: { 'Retry-After': '1' } },
            )
          : HttpResponse.json(jobSearchResponse())
      }),
    )
    renderRoute('/jobs?keywords=php')

    expect(await screen.findByRole('button', { name: 'Search again in 1 s' })).toBeDisabled()

    const searchButton = await screen.findByRole(
      'button',
      { name: 'Search jobs' },
      { timeout: 2500 },
    )
    expect(searchButton).toBeEnabled()
    await user.click(searchButton)

    expect(await screen.findByRole('link', { name: testJob.title })).toBeInTheDocument()
    expect(calls).toBe(2)
  })

  it('retries once after the Retry-After period when the provider asks', async () => {
    let calls = 0
    server.use(
      http.get('/api/jobs', () => {
        calls += 1
        return calls === 1
          ? HttpResponse.json(
              { message: 'Job search is temporarily unavailable.' },
              { status: 503, headers: { 'Retry-After': '0' } },
            )
          : HttpResponse.json(jobSearchResponse())
      }),
    )
    renderRoute('/jobs?keywords=php')

    expect(await screen.findByRole('link', { name: testJob.title })).toBeInTheDocument()
    expect(calls).toBe(2)
  })

  it.each([
    [429, 'Too many job searches in a short time.'],
    [502, 'Job search is temporarily unavailable.'],
    [500, 'Jobs could not be loaded.'],
  ])('shows a specific message for a %i response', async (status, message) => {
    server.use(http.get('/api/jobs', () => HttpResponse.json({ message: 'x' }, { status })))
    renderRoute('/jobs?keywords=php')

    expect(await screen.findByRole('alert')).toHaveTextContent(message)
  })

  it('shows field errors from a rejected search without offering a retry', async () => {
    server.use(
      http.get('/api/jobs', () =>
        HttpResponse.json(
          {
            message: 'Invalid.',
            errors: { salary_max: ['The maximum salary must be at least the minimum salary.'] },
          },
          { status: 422 },
        ),
      ),
    )
    renderRoute('/jobs?keywords=php&salary_min=50000&salary_max=40000')

    expect(await screen.findByRole('alert')).toHaveTextContent('Please check your search criteria.')
    expect(screen.getByLabelText('Maximum salary')).toHaveAccessibleDescription(
      'The maximum salary must be at least the minimum salary.',
    )
    expect(screen.queryByRole('button', { name: 'Retry' })).not.toBeInTheDocument()
  })

  it('renders provider text as inert text', async () => {
    const hostile: JobSummaryDto = {
      ...testJob,
      title: '<img src=x onerror=alert(1)>',
      summary: '<script>alert("x")</script>',
    }
    server.use(http.get('/api/jobs', () => HttpResponse.json(jobSearchResponse([hostile]))))
    const { container } = renderRoute('/jobs?keywords=php')

    const results = await screen.findByRole('region', { name: 'Search results' })
    expect(await within(results).findByRole('link', { name: hostile.title })).toBeInTheDocument()
    expect(within(results).getByText(hostile.summary ?? '')).toBeInTheDocument()
    expect(container.querySelector('img, script')).toBeNull()
  })

  it('removes cached job results when the user signs out', async () => {
    const user = userEvent.setup()
    let signedIn = true
    server.use(
      http.get('/api/user', () =>
        signedIn
          ? HttpResponse.json({ data: testUser })
          : HttpResponse.json({ message: 'Unauthenticated.' }, { status: 401 }),
      ),
      http.post('/api/auth/logout', () => {
        signedIn = false
        return new HttpResponse(null, { status: 204 })
      }),
    )
    const { queryClient } = renderRoute('/jobs?keywords=php')
    await screen.findByRole('link', { name: testJob.title })
    expect(queryClient.getQueriesData({ queryKey: jobsQueryKey })).not.toHaveLength(0)

    await user.click(screen.getByRole('button', { name: 'Sign out' }))

    expect(await screen.findByRole('heading', { name: 'Sign in to CareerHub' })).toBeInTheDocument()
    expect(queryClient.getQueriesData({ queryKey: jobsQueryKey })).toHaveLength(0)
  })
})
