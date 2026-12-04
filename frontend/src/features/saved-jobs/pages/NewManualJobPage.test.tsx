import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { beforeEach, describe, expect, it } from 'vitest'
import { testManualJob } from '../../../mocks/fixtures'
import { signedInHandlers } from '../../../mocks/handlers'
import { server } from '../../../mocks/server'
import { renderRoute } from '../../../test/render'

describe('NewManualJobPage', () => {
  beforeEach(() => {
    server.use(...signedInHandlers())
  })

  it('saves a manual job and opens it', async () => {
    const user = userEvent.setup()
    let body: unknown
    server.use(
      http.post('/api/saved-jobs', async ({ request }) => {
        body = await request.json()
        return HttpResponse.json({ data: testManualJob }, { status: 201 })
      }),
      http.get('/api/saved-jobs/42', () => HttpResponse.json({ data: testManualJob })),
    )
    const { router } = renderRoute('/saved-jobs/new')

    await user.type(await screen.findByLabelText('Job title'), 'Platform Engineer')
    await user.type(screen.getByLabelText('Employer'), 'Fictional Widgets plc')
    await user.type(screen.getByLabelText('Minimum salary'), '50000')
    await user.selectOptions(screen.getByLabelText('Contract type'), 'Contract')
    await user.type(screen.getByLabelText('Closing date'), '2026-12-20')
    await user.click(screen.getByRole('button', { name: 'Save job' }))

    await waitFor(() => {
      expect(router.state.location.pathname).toBe('/saved-jobs/42')
    })
    expect(body).toEqual({
      title: 'Platform Engineer',
      employer_name: 'Fictional Widgets plc',
      location: null,
      salary: { minimum: 50000, maximum: null, currency: 'GBP', period: 'year' },
      posted_on: null,
      expires_on: '2026-12-20',
      description: null,
      contract_type: 'contract',
      working_hours: null,
      listing_url: null,
    })
  })

  it('shows server validation errors next to the fields', async () => {
    const user = userEvent.setup()
    server.use(
      http.post('/api/saved-jobs', () =>
        HttpResponse.json(
          {
            message: 'The given data was invalid.',
            errors: {
              'salary.maximum': ['The maximum salary must be at least the minimum salary.'],
            },
          },
          { status: 422 },
        ),
      ),
    )
    renderRoute('/saved-jobs/new')

    await user.type(await screen.findByLabelText('Job title'), 'Platform Engineer')
    await user.click(screen.getByRole('button', { name: 'Save job' }))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Please correct the highlighted fields.',
    )
    expect(screen.getByLabelText('Maximum salary')).toHaveAccessibleDescription(
      'The maximum salary must be at least the minimum salary.',
    )
  })

  it('shows a rule broken outside a single field', async () => {
    const user = userEvent.setup()
    server.use(
      http.post('/api/saved-jobs', () =>
        HttpResponse.json(
          { message: 'The listing URL must be an absolute https URL of at most 2048 characters.' },
          { status: 422 },
        ),
      ),
    )
    renderRoute('/saved-jobs/new')

    await user.type(await screen.findByLabelText('Job title'), 'Platform Engineer')
    await user.click(screen.getByRole('button', { name: 'Save job' }))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'The listing URL must be an absolute https URL of at most 2048 characters.',
    )
  })
})
