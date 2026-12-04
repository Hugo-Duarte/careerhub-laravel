import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { delay, http, HttpResponse } from 'msw'
import { beforeEach, describe, expect, it } from 'vitest'
import { savedJobsResponse, testManualJob, testSavedJob } from '../../../mocks/fixtures'
import { signedInHandlers } from '../../../mocks/handlers'
import { server } from '../../../mocks/server'
import { queryClientWithoutRetries, renderRoute } from '../../../test/render'

describe('SavedJobsPage', () => {
  beforeEach(() => {
    server.use(...signedInHandlers())
  })

  it('shows a loading state while saved jobs are fetched', async () => {
    server.use(
      http.get('/api/saved-jobs', async () => {
        await delay('infinite')
        return HttpResponse.json(savedJobsResponse())
      }),
    )
    renderRoute('/saved-jobs')

    expect(await screen.findByText('Loading your saved jobs…')).toBeInTheDocument()
  })

  it('lists saved jobs with their source and links to each one', async () => {
    server.use(http.get('/api/saved-jobs', () => HttpResponse.json(savedJobsResponse())))
    renderRoute('/saved-jobs')

    expect(await screen.findByText('2 saved jobs')).toBeInTheDocument()
    const reedJob = screen.getByRole('article', { name: testSavedJob.title })
    expect(within(reedJob).getByRole('link', { name: testSavedJob.title })).toHaveAttribute(
      'href',
      '/saved-jobs/41',
    )
    expect(
      within(reedJob).getByText('£45,000 – £55,000 per year · Closes 31 Dec 2026'),
    ).toBeInTheDocument()
    expect(within(reedJob).getByText('Reed · Saved 3 Dec 2026')).toBeInTheDocument()
    const manualJob = screen.getByRole('article', { name: testManualJob.title })
    expect(within(manualJob).getByText('Manual entry · Saved 2 Dec 2026')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Saved jobs' })).toHaveAttribute('aria-current', 'page')
  })

  it('explains how to add jobs when there are none', async () => {
    renderRoute('/saved-jobs')

    expect(await screen.findByText(/You have no saved jobs yet/)).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'job search' })).toHaveAttribute('href', '/jobs')
    expect(screen.getByRole('link', { name: 'Add a job' })).toHaveAttribute(
      'href',
      '/saved-jobs/new',
    )
  })

  it('moves between pages through the URL', async () => {
    const user = userEvent.setup()
    server.use(
      http.get('/api/saved-jobs', ({ request }) => {
        const page = Number(new URL(request.url).searchParams.get('page'))
        const job = page === 1 ? testSavedJob : testManualJob
        return HttpResponse.json(savedJobsResponse([job], { page, total: 26, total_pages: 2 }))
      }),
    )
    const { router } = renderRoute('/saved-jobs')

    expect(await screen.findByText(testSavedJob.title)).toBeInTheDocument()
    await user.click(screen.getByRole('button', { name: 'Next page' }))

    expect(await screen.findByText(testManualJob.title)).toBeInTheDocument()
    expect(router.state.location.search).toBe('?page=2')
  })

  it('offers a retry when saved jobs cannot be loaded', async () => {
    server.use(
      http.get('/api/saved-jobs', () => HttpResponse.json({ message: 'Error.' }, { status: 500 })),
    )
    renderRoute('/saved-jobs', { queryClient: queryClientWithoutRetries() })

    const alert = await screen.findByRole('alert')
    expect(alert).toHaveTextContent('Your saved jobs could not be loaded.')
    expect(within(alert).getByRole('button', { name: 'Retry' })).toBeEnabled()
  })
})
