import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { beforeEach, describe, expect, it } from 'vitest'
import { testApplication, testManualJob, testSavedJob } from '../../../mocks/fixtures'
import { signedInHandlers } from '../../../mocks/handlers'
import { server } from '../../../mocks/server'
import { renderRoute } from '../../../test/render'
import type { SavedJobDto } from '../dtos/SavedJobDto'

function serveSavedJobs(...jobs: SavedJobDto[]) {
  server.use(
    http.get('/api/saved-jobs/:id', ({ params }) => {
      const job = jobs.find((candidate) => String(candidate.id) === params.id)
      return job === undefined
        ? HttpResponse.json({ message: 'Saved job not found.' }, { status: 404 })
        : HttpResponse.json({ data: job })
    }),
  )
}

describe('SavedJobDetailPage', () => {
  beforeEach(() => {
    server.use(...signedInHandlers())
  })

  it('shows a provider snapshot with its capture time, attribution and no edit option', async () => {
    serveSavedJobs(testSavedJob)
    renderRoute('/saved-jobs/41')

    expect(await screen.findByRole('heading', { name: testSavedJob.title })).toBeInTheDocument()
    expect(screen.getByText('£45,000 – £55,000 per year')).toBeInTheDocument()
    expect(screen.getByText('Reed')).toBeInTheDocument()
    expect(
      screen.getByText(/A copy of this listing taken from Reed on 3 Dec 2026/),
    ).toBeInTheDocument()
    const listing = screen.getByRole('link', { name: 'View on Reed' })
    expect(listing).toHaveAttribute('href', testSavedJob.listing_url)
    expect(listing).toHaveAttribute('rel', 'noopener noreferrer nofollow')
    expect(screen.getByRole('region', { name: 'Job description' })).toHaveTextContent(
      '• PHP & Laravel',
    )
    expect(screen.queryByRole('link', { name: 'Edit' })).not.toBeInTheDocument()
  })

  it('offers editing for a manual job and links to its advert', async () => {
    serveSavedJobs(testManualJob)
    renderRoute('/saved-jobs/42')

    expect(await screen.findByRole('heading', { name: testManualJob.title })).toBeInTheDocument()
    expect(screen.getByText('Manual entry')).toBeInTheDocument()
    expect(screen.queryByText(/A copy of this listing/)).not.toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'View the job advert' })).toHaveAttribute(
      'href',
      testManualJob.listing_url,
    )
    expect(screen.getByRole('link', { name: 'Edit' })).toHaveAttribute(
      'href',
      '/saved-jobs/42/edit',
    )
  })

  it('does not link to a URL that is not https', async () => {
    serveSavedJobs({ ...testManualJob, listing_url: 'javascript:alert(1)' })
    renderRoute('/saved-jobs/42')

    expect(await screen.findByRole('heading', { name: testManualJob.title })).toBeInTheDocument()
    expect(screen.queryByRole('link', { name: 'View the job advert' })).not.toBeInTheDocument()
  })

  it.each(['/saved-jobs/99', '/saved-jobs/abc'])('shows not found for %s', async (path) => {
    serveSavedJobs(testSavedJob)
    renderRoute(path)

    expect(await screen.findByRole('heading', { name: 'Saved job not found' })).toBeInTheDocument()
  })

  it('removes the job after confirmation and returns to the list', async () => {
    const user = userEvent.setup()
    let deleted = false
    serveSavedJobs(testManualJob)
    server.use(
      http.delete('/api/saved-jobs/42', () => {
        deleted = true
        return new HttpResponse(null, { status: 204 })
      }),
    )
    const { router } = renderRoute('/saved-jobs/42')

    await user.click(await screen.findByRole('button', { name: 'Remove from saved jobs' }))
    expect(screen.getByText('Remove this job from your saved jobs?')).toBeInTheDocument()
    await user.click(screen.getByRole('button', { name: 'Remove' }))

    await waitFor(() => {
      expect(router.state.location.pathname).toBe('/saved-jobs')
    })
    expect(deleted).toBe(true)
  })

  it('warns that removing the job also deletes its tracked application', async () => {
    const user = userEvent.setup()
    serveSavedJobs(testManualJob)
    server.use(
      http.get('/api/saved-jobs/42/application', () =>
        HttpResponse.json({ data: testApplication }),
      ),
    )
    renderRoute('/saved-jobs/42')

    await screen.findByText('Interviewing')
    await user.click(screen.getByRole('button', { name: 'Remove from saved jobs' }))

    expect(
      screen.getByText(
        'The application you are tracking for this job, with its status, dates and notes, will be deleted too.',
      ),
    ).toBeInTheDocument()
  })

  it('keeps the job when removal is cancelled', async () => {
    const user = userEvent.setup()
    let deleted = false
    serveSavedJobs(testManualJob)
    server.use(
      http.delete('/api/saved-jobs/42', () => {
        deleted = true
        return new HttpResponse(null, { status: 204 })
      }),
    )
    renderRoute('/saved-jobs/42')

    await user.click(await screen.findByRole('button', { name: 'Remove from saved jobs' }))
    await user.click(screen.getByRole('button', { name: 'Cancel' }))

    expect(screen.getByRole('button', { name: 'Remove from saved jobs' })).toBeInTheDocument()
    expect(deleted).toBe(false)
  })

  it('reports a failed removal and stays on the page', async () => {
    const user = userEvent.setup()
    serveSavedJobs(testManualJob)
    server.use(
      http.delete('/api/saved-jobs/42', () =>
        HttpResponse.json({ message: 'Error.' }, { status: 500 }),
      ),
    )
    const { router } = renderRoute('/saved-jobs/42')

    await user.click(await screen.findByRole('button', { name: 'Remove from saved jobs' }))
    await user.click(screen.getByRole('button', { name: 'Remove' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('The job could not be removed.')
    expect(router.state.location.pathname).toBe('/saved-jobs/42')
  })
})
