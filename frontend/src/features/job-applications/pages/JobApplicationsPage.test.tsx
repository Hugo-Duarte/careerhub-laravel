import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { beforeEach, describe, expect, it } from 'vitest'
import { jobApplicationsResponse, testApplication } from '../../../mocks/fixtures'
import { signedInHandlers } from '../../../mocks/handlers'
import { server } from '../../../mocks/server'
import { queryClientWithoutRetries, renderRoute } from '../../../test/render'

const listPath = '/api/job-applications'

describe('JobApplicationsPage', () => {
  beforeEach(() => {
    server.use(...signedInHandlers())
  })

  it('lists applications with their job, status and dates', async () => {
    server.use(
      http.get(listPath, () =>
        HttpResponse.json(
          jobApplicationsResponse([
            { ...testApplication, follow_up_on: '2099-12-31' },
            {
              ...testApplication,
              saved_job_id: 41,
              status: 'applied',
              applied_on: '2020-01-01',
              follow_up_on: '2020-01-08',
            },
          ]),
        ),
      ),
    )
    renderRoute('/applications')

    expect(await screen.findByText('2 applications')).toBeInTheDocument()
    const [first, second] = screen.getAllByRole('article')
    expect(screen.getAllByRole('article')).toHaveLength(2)
    expect(within(first).getByRole('link', { name: 'Platform Engineer' })).toHaveAttribute(
      'href',
      '/saved-jobs/42',
    )
    expect(first).toHaveTextContent('Fictional Widgets plc · Sampleton')
    expect(first).toHaveTextContent('InterviewingApplied 1 Dec 2026 · Follow up 31 Dec 2099')
    expect(within(first).queryByText('Follow-up due')).not.toBeInTheDocument()
    expect(within(second).getByRole('link', { name: 'Backend Engineer' })).toHaveAttribute(
      'href',
      '/saved-jobs/41',
    )
    expect(within(second).getByText('Follow-up due')).toBeInTheDocument()
    expect(second).toHaveTextContent('Reed')
  })

  it('explains how to start when nothing is tracked', async () => {
    renderRoute('/applications')

    expect(await screen.findByText(/You are not tracking any applications yet/)).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'saved jobs' })).toHaveAttribute('href', '/saved-jobs')
  })

  it('filters by status through the address', async () => {
    const user = userEvent.setup()
    const statuses: (string | null)[] = []
    server.use(
      http.get(listPath, ({ request }) => {
        const status = new URL(request.url).searchParams.get('status')
        statuses.push(status)
        return HttpResponse.json(jobApplicationsResponse(status === null ? [testApplication] : []))
      }),
    )
    const { router } = renderRoute('/applications')

    await screen.findByText('1 application')
    await user.selectOptions(screen.getByLabelText('Status'), 'Rejected')

    expect(await screen.findByText('No applications have this status.')).toBeInTheDocument()
    expect(router.state.location.search).toBe('?status=rejected')
    expect(statuses).toEqual([null, 'rejected'])
  })

  it('keeps the status filter when changing page', async () => {
    const user = userEvent.setup()
    const queries: string[] = []
    server.use(
      http.get(listPath, ({ request }) => {
        queries.push(new URL(request.url).search)
        return HttpResponse.json(
          jobApplicationsResponse([testApplication], { total: 26, total_pages: 2 }),
        )
      }),
    )
    renderRoute('/applications?status=interviewing')

    await user.click(await screen.findByRole('button', { name: 'Next page' }))

    await waitFor(() => {
      expect(queries).toEqual(['?page=1&status=interviewing', '?page=2&status=interviewing'])
    })
  })

  it('ignores an unknown status in the address', async () => {
    let status: string | null = 'unset'
    server.use(
      http.get(listPath, ({ request }) => {
        status = new URL(request.url).searchParams.get('status')
        return HttpResponse.json(jobApplicationsResponse([]))
      }),
    )
    renderRoute('/applications?status=ghosted')

    await screen.findByText(/You are not tracking any applications yet/)
    expect(status).toBeNull()
    expect(screen.getByLabelText('Status')).toHaveValue('all')
  })

  it('reports a load failure and retries', async () => {
    const user = userEvent.setup()
    let attempts = 0
    server.use(
      http.get(listPath, () => {
        attempts += 1
        return attempts === 1
          ? HttpResponse.json({}, { status: 500 })
          : HttpResponse.json(jobApplicationsResponse())
      }),
    )
    renderRoute('/applications', { queryClient: queryClientWithoutRetries() })

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Your applications could not be loaded.',
    )
    await user.click(screen.getByRole('button', { name: 'Retry' }))

    expect(await screen.findByText('1 application')).toBeInTheDocument()
  })
})
