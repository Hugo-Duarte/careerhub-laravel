import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { describe, expect, it } from 'vitest'
import { server } from '../mocks/server'
import { renderWithQueryClient } from '../test/render'
import { HealthStatus } from './HealthStatus'

function definition(term: string): HTMLElement {
  const dt = screen.getByText(term, { selector: 'dt' })
  const dd = dt.nextElementSibling
  if (!(dd instanceof HTMLElement)) {
    throw new Error(`No definition for ${term}`)
  }
  return dd
}

describe('HealthStatus', () => {
  it('shows a loading state, then the healthy API and database status', async () => {
    renderWithQueryClient(<HealthStatus />)

    expect(screen.getByRole('status')).toHaveTextContent('Checking API status…')

    const panel = await screen.findByRole('status', { name: 'API health' })
    expect(within(panel).getByText('API', { selector: 'dt' })).toBeInTheDocument()
    expect(definition('API')).toHaveTextContent('ok')
    expect(definition('Database')).toHaveTextContent('ok')
  })

  it('shows a degraded status when the API reports the database as unavailable (503)', async () => {
    server.use(
      http.get('/api/health', () =>
        HttpResponse.json({ status: 'degraded', database: 'unavailable' }, { status: 503 }),
      ),
    )

    renderWithQueryClient(<HealthStatus />)

    await screen.findByRole('status', { name: 'API health' })
    expect(definition('API')).toHaveTextContent('degraded')
    expect(definition('Database')).toHaveTextContent('unavailable')
  })

  it('shows an error when the API cannot be reached, and recovers on retry', async () => {
    server.use(http.get('/api/health', () => HttpResponse.error(), { once: true }))

    renderWithQueryClient(<HealthStatus />)

    const alert = await screen.findByRole('alert')
    expect(alert).toHaveTextContent('The CareerHub API could not be reached.')

    await userEvent.click(within(alert).getByRole('button', { name: 'Retry' }))

    await screen.findByRole('status', { name: 'API health' })
    expect(definition('API')).toHaveTextContent('ok')
  })

  it('shows an error for an unexpected server error without a health payload', async () => {
    server.use(
      http.get('/api/health', () =>
        HttpResponse.json({ message: 'Server Error' }, { status: 500 }),
      ),
    )

    renderWithQueryClient(<HealthStatus />)

    expect(await screen.findByRole('alert')).toHaveTextContent('could not be reached')
  })

  it('treats a malformed success payload as an error', async () => {
    server.use(http.get('/api/health', () => HttpResponse.json({ status: 'maybe' })))

    renderWithQueryClient(<HealthStatus />)

    expect(await screen.findByRole('alert')).toBeInTheDocument()
  })
})
