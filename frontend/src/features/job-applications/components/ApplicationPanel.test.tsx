import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { beforeEach, describe, expect, it } from 'vitest'
import { applicationChangedResponse, testApplication, testManualJob } from '../../../mocks/fixtures'
import { signedInHandlers } from '../../../mocks/handlers'
import { server } from '../../../mocks/server'
import { queryClientWithoutRetries, renderRoute } from '../../../test/render'
import type { JobApplicationDto } from '../dtos/JobApplicationDto'
import { jobApplicationsQueryKey } from '../hooks/useJobApplications'

const path = '/api/saved-jobs/42/application'

function serveApplication(application: JobApplicationDto) {
  server.use(http.get(path, () => HttpResponse.json({ data: application })))
}

async function findPanel() {
  return screen.findByRole('region', { name: 'Application' })
}

describe('ApplicationPanel', () => {
  beforeEach(() => {
    server.use(
      ...signedInHandlers(),
      http.get('/api/saved-jobs/42', () => HttpResponse.json({ data: testManualJob })),
    )
  })

  it('shows the tracked status, dates and notes', async () => {
    serveApplication({ ...testApplication, follow_up_on: '2099-12-31' })
    renderRoute('/saved-jobs/42')

    const panel = await findPanel()
    expect(await within(panel).findByText('Interviewing')).toBeInTheDocument()
    expect(within(panel).getByText('1 Dec 2026')).toBeInTheDocument()
    expect(within(panel).getByText('31 Dec 2099')).toBeInTheDocument()
    expect(within(panel).getByText('First interview booked.')).toBeInTheDocument()
    expect(within(panel).queryByText('Follow-up due')).not.toBeInTheDocument()
  })

  it('marks a follow-up that is due while the process is open', async () => {
    serveApplication({ ...testApplication, follow_up_on: '2020-01-01', applied_on: '2020-01-01' })
    renderRoute('/saved-jobs/42')

    expect(await within(await findPanel()).findByText('Follow-up due')).toBeInTheDocument()
  })

  it('shows a prepared application without dates', async () => {
    serveApplication({
      ...testApplication,
      status: 'preparing',
      applied_on: null,
      follow_up_on: null,
      notes: null,
    })
    renderRoute('/saved-jobs/42')

    const panel = await findPanel()
    expect(await within(panel).findByText('Not yet')).toBeInTheDocument()
    expect(within(panel).getByText('No date set')).toBeInTheDocument()
  })

  it('tracks a new application', async () => {
    const user = userEvent.setup()
    let body: unknown = null
    server.use(
      http.post(path, async ({ request }) => {
        body = await request.json()
        return HttpResponse.json(
          {
            data: {
              ...testApplication,
              status: 'applied',
              follow_up_on: null,
              notes: 'Applied online.',
              version: 1,
            },
          },
          { status: 201 },
        )
      }),
    )
    renderRoute('/saved-jobs/42')

    const panel = await findPanel()
    expect(
      await within(panel).findByText('You are not tracking an application for this job.'),
    ).toBeInTheDocument()
    await user.click(within(panel).getByRole('button', { name: 'Track application' }))
    expect(within(panel).getByLabelText('Status')).toHaveValue('applied')
    await user.type(within(panel).getByLabelText('Date applied'), '2026-12-01')
    await user.type(within(panel).getByLabelText('Notes'), 'Applied online.')
    await user.click(within(panel).getByRole('button', { name: 'Track application' }))

    expect(await within(panel).findByText('Applied online.')).toBeInTheDocument()
    expect(body).toEqual({
      status: 'applied',
      applied_on: '2026-12-01',
      follow_up_on: null,
      notes: 'Applied online.',
    })
    expect(within(panel).getByRole('button', { name: 'Edit application' })).toBeInTheDocument()
  })

  it('cancels tracking without sending anything', async () => {
    const user = userEvent.setup()
    renderRoute('/saved-jobs/42')

    const panel = await findPanel()
    await user.click(await within(panel).findByRole('button', { name: 'Track application' }))
    await user.click(within(panel).getByRole('button', { name: 'Cancel' }))

    expect(within(panel).getByRole('button', { name: 'Track application' })).toBeInTheDocument()
    expect(within(panel).queryByRole('form')).not.toBeInTheDocument()
  })

  it('updates the application with the version it read', async () => {
    const user = userEvent.setup()
    let body: unknown = null
    serveApplication(testApplication)
    server.use(
      http.put(path, async ({ request }) => {
        body = await request.json()
        return HttpResponse.json({ data: { ...testApplication, status: 'offer', version: 3 } })
      }),
    )
    renderRoute('/saved-jobs/42')

    const panel = await findPanel()
    await user.click(await within(panel).findByRole('button', { name: 'Edit application' }))
    expect(within(panel).getByLabelText('Date applied')).toHaveValue('2026-12-01')
    await user.selectOptions(within(panel).getByLabelText('Status'), 'Offer received')
    await user.click(within(panel).getByRole('button', { name: 'Save application' }))

    expect(await within(panel).findByText('Offer received')).toBeInTheDocument()
    expect(body).toEqual({
      status: 'offer',
      applied_on: '2026-12-01',
      follow_up_on: '2026-12-15',
      notes: 'First interview booked.',
      id: 7,
      version: 2,
    })
  })

  it('shows field errors from the server and keeps the form open', async () => {
    const user = userEvent.setup()
    server.use(
      http.post(path, () =>
        HttpResponse.json(
          {
            message: 'An application date is required unless the application is being prepared.',
            errors: {
              applied_on: [
                'An application date is required unless the application is being prepared.',
              ],
            },
          },
          { status: 422 },
        ),
      ),
    )
    renderRoute('/saved-jobs/42')

    const panel = await findPanel()
    await user.click(await within(panel).findByRole('button', { name: 'Track application' }))
    await user.click(within(panel).getByRole('button', { name: 'Track application' }))

    expect(await within(panel).findByRole('alert')).toHaveTextContent(
      'Please correct the highlighted fields.',
    )
    expect(within(panel).getByLabelText('Date applied')).toHaveAccessibleDescription(
      expect.stringContaining(
        'An application date is required unless the application is being prepared.',
      ) as string,
    )
  })

  it('offers to reload when the application changed elsewhere', async () => {
    const user = userEvent.setup()
    let stored: JobApplicationDto = testApplication
    server.use(
      http.get(path, () => HttpResponse.json({ data: stored })),
      http.put(path, () => HttpResponse.json(applicationChangedResponse, { status: 409 })),
    )
    renderRoute('/saved-jobs/42')

    const panel = await findPanel()
    await user.click(await within(panel).findByRole('button', { name: 'Edit application' }))
    stored = { ...testApplication, status: 'rejected', version: 3 }
    await user.selectOptions(within(panel).getByLabelText('Status'), 'Withdrawn')
    await user.click(within(panel).getByRole('button', { name: 'Save application' }))

    expect(await within(panel).findByRole('alert')).toHaveTextContent(
      applicationChangedResponse.message,
    )
    await user.click(within(panel).getByRole('button', { name: 'Reload' }))

    expect(await within(panel).findByText('Rejected')).toBeInTheDocument()
    expect(within(panel).queryByRole('alert')).not.toBeInTheDocument()
  })

  it('keeps the version and record it opened when the application refreshes during editing', async () => {
    const user = userEvent.setup()
    let stored: JobApplicationDto = testApplication
    let body: unknown = null
    server.use(
      http.get(path, () => HttpResponse.json({ data: stored })),
      http.put(path, async ({ request }) => {
        body = await request.json()
        return HttpResponse.json(applicationChangedResponse, { status: 409 })
      }),
    )
    const { queryClient } = renderRoute('/saved-jobs/42')

    const panel = await findPanel()
    await user.click(await within(panel).findByRole('button', { name: 'Edit application' }))
    stored = { ...testApplication, id: 8, status: 'rejected', version: 1 }
    await act(() => queryClient.refetchQueries({ queryKey: jobApplicationsQueryKey }))
    await user.selectOptions(within(panel).getByLabelText('Status'), 'Withdrawn')
    await user.click(within(panel).getByRole('button', { name: 'Save application' }))

    expect(await within(panel).findByRole('alert')).toHaveTextContent(
      applicationChangedResponse.message,
    )
    expect(body).toMatchObject({ status: 'withdrawn', id: 7, version: 2 })
  })

  it('still updates, not creates, when the application disappears during editing', async () => {
    const user = userEvent.setup()
    let stored: JobApplicationDto | null = testApplication
    const methods: string[] = []
    server.use(
      http.get(path, () =>
        stored === null
          ? HttpResponse.json(
              { message: 'No application is being tracked for this job.' },
              { status: 404 },
            )
          : HttpResponse.json({ data: stored }),
      ),
      http.post(path, () => {
        methods.push('POST')
        return HttpResponse.json({ data: testApplication }, { status: 201 })
      }),
      http.put(path, () => {
        methods.push('PUT')
        return HttpResponse.json(
          { message: 'No application is being tracked for this job.' },
          { status: 404 },
        )
      }),
    )
    const { queryClient } = renderRoute('/saved-jobs/42')

    const panel = await findPanel()
    await user.click(await within(panel).findByRole('button', { name: 'Edit application' }))
    stored = null
    await act(() => queryClient.refetchQueries({ queryKey: jobApplicationsQueryKey }))
    await user.click(within(panel).getByRole('button', { name: 'Save application' }))

    expect(await within(panel).findByRole('alert')).toHaveTextContent(
      'No application is being tracked for this job.',
    )
    expect(methods).toEqual(['PUT'])
    expect(within(panel).getByRole('button', { name: 'Reload' })).toBeInTheDocument()
  })

  it('still creates, not updates, when an application appears while tracking a new one', async () => {
    const user = userEvent.setup()
    let stored: JobApplicationDto | null = null
    const methods: string[] = []
    server.use(
      http.get(path, () =>
        stored === null
          ? HttpResponse.json(
              { message: 'No application is being tracked for this job.' },
              { status: 404 },
            )
          : HttpResponse.json({ data: stored }),
      ),
      http.post(path, () => {
        methods.push('POST')
        return HttpResponse.json(
          { message: 'An application is already being tracked for this job.' },
          { status: 409 },
        )
      }),
      http.put(path, () => {
        methods.push('PUT')
        return HttpResponse.json({ data: testApplication })
      }),
    )
    const { queryClient } = renderRoute('/saved-jobs/42')

    const panel = await findPanel()
    await user.click(await within(panel).findByRole('button', { name: 'Track application' }))
    stored = testApplication
    await act(() => queryClient.refetchQueries({ queryKey: jobApplicationsQueryKey }))
    expect(within(panel).getByRole('button', { name: 'Track application' })).toBeInTheDocument()
    await user.type(within(panel).getByLabelText('Date applied'), '2026-12-01')
    await user.click(within(panel).getByRole('button', { name: 'Track application' }))

    expect(await within(panel).findByRole('alert')).toHaveTextContent(
      'An application is already being tracked for this job.',
    )
    expect(methods).toEqual(['POST'])
    await user.click(within(panel).getByRole('button', { name: 'Reload' }))
    expect(await within(panel).findByText('Interviewing')).toBeInTheDocument()
  })

  it('stops tracking after confirmation', async () => {
    const user = userEvent.setup()
    let deleted = false
    serveApplication(testApplication)
    server.use(
      http.delete(path, () => {
        deleted = true
        return new HttpResponse(null, { status: 204 })
      }),
    )
    renderRoute('/saved-jobs/42')

    const panel = await findPanel()
    await user.click(await within(panel).findByRole('button', { name: 'Stop tracking' }))
    expect(
      within(panel).getByText(
        'Stop tracking this application? Its status, dates and notes will be deleted.',
      ),
    ).toBeInTheDocument()
    await user.click(within(panel).getByRole('button', { name: 'Stop tracking' }))

    expect(
      await within(panel).findByText('You are not tracking an application for this job.'),
    ).toBeInTheDocument()
    expect(deleted).toBe(true)
  })

  it('reports a failed removal and keeps the application', async () => {
    const user = userEvent.setup()
    serveApplication(testApplication)
    server.use(http.delete(path, () => HttpResponse.json({}, { status: 500 })))
    renderRoute('/saved-jobs/42')

    const panel = await findPanel()
    await user.click(await within(panel).findByRole('button', { name: 'Stop tracking' }))
    await user.click(within(panel).getByRole('button', { name: 'Stop tracking' }))

    expect(await within(panel).findByRole('alert')).toHaveTextContent(
      'The application could not be removed. Please try again.',
    )
    expect(within(panel).getByText('Interviewing')).toBeInTheDocument()
  })

  it('reports a load failure and retries', async () => {
    const user = userEvent.setup()
    let attempts = 0
    server.use(
      http.get(path, () => {
        attempts += 1
        return attempts === 1
          ? HttpResponse.json({}, { status: 500 })
          : HttpResponse.json({ data: testApplication })
      }),
    )
    renderRoute('/saved-jobs/42', { queryClient: queryClientWithoutRetries() })

    const panel = await findPanel()
    expect(await within(panel).findByRole('alert')).toHaveTextContent(
      'Your application for this job could not be loaded.',
    )
    await user.click(within(panel).getByRole('button', { name: 'Retry' }))

    await waitFor(() => {
      expect(within(panel).getByText('Interviewing')).toBeInTheDocument()
    })
  })
})
