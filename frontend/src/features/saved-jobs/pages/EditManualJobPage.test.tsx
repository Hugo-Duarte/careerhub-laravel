import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { beforeEach, describe, expect, it } from 'vitest'
import { testManualJob, testSavedJob } from '../../../mocks/fixtures'
import { signedInHandlers } from '../../../mocks/handlers'
import { server } from '../../../mocks/server'
import { renderRoute } from '../../../test/render'

describe('EditManualJobPage', () => {
  beforeEach(() => {
    server.use(...signedInHandlers())
  })

  it('replaces a manual job with PUT and returns to it', async () => {
    const user = userEvent.setup()
    let body: unknown
    server.use(
      http.get('/api/saved-jobs/42', () => HttpResponse.json({ data: testManualJob })),
      http.put('/api/saved-jobs/42', async ({ request }) => {
        body = await request.json()
        return HttpResponse.json({ data: { ...testManualJob, title: 'Senior Platform Engineer' } })
      }),
    )
    const { router } = renderRoute('/saved-jobs/42/edit')

    const title = await screen.findByLabelText('Job title')
    expect(title).toHaveValue('Platform Engineer')
    await user.clear(title)
    await user.type(title, 'Senior Platform Engineer')
    await user.click(screen.getByRole('button', { name: 'Save changes' }))

    await waitFor(() => {
      expect(router.state.location.pathname).toBe('/saved-jobs/42')
    })
    expect(body).toMatchObject({ title: 'Senior Platform Engineer', contract_type: 'contract' })
  })

  it('does not offer a form for a provider snapshot', async () => {
    server.use(http.get('/api/saved-jobs/41', () => HttpResponse.json({ data: testSavedJob })))
    renderRoute('/saved-jobs/41/edit')

    expect(
      await screen.findByRole('heading', { name: 'This job cannot be edited' }),
    ).toBeInTheDocument()
    expect(screen.queryByRole('form', { name: 'Job details' })).not.toBeInTheDocument()
  })

  it('explains when the server refuses to edit the job', async () => {
    const user = userEvent.setup()
    server.use(
      http.get('/api/saved-jobs/42', () => HttpResponse.json({ data: testManualJob })),
      http.put('/api/saved-jobs/42', () =>
        HttpResponse.json(
          { message: 'A job saved from a job provider cannot be edited.' },
          { status: 409 },
        ),
      ),
    )
    renderRoute('/saved-jobs/42/edit')

    await user.click(await screen.findByRole('button', { name: 'Save changes' }))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'A job saved from a job site cannot be edited.',
    )
  })
})
