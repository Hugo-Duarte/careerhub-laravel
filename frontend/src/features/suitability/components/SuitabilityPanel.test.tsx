import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { beforeEach, describe, expect, it } from 'vitest'
import { testManualJob, testSuitability } from '../../../mocks/fixtures'
import { signedInHandlers } from '../../../mocks/handlers'
import { server } from '../../../mocks/server'
import { queryClientWithoutRetries, renderRoute } from '../../../test/render'
import type { SuitabilityAssessmentDto } from '../dtos/SuitabilityAssessmentDto'

const suitabilityPath = '/api/saved-jobs/42/suitability'

function serveAssessment(assessment: SuitabilityAssessmentDto) {
  server.use(http.get(suitabilityPath, () => HttpResponse.json({ data: assessment })))
}

async function findPanel() {
  return screen.findByRole('region', { name: 'Suitability' })
}

describe('SuitabilityPanel', () => {
  beforeEach(() => {
    server.use(
      ...signedInHandlers(),
      http.get('/api/saved-jobs/42', () => HttpResponse.json({ data: testManualJob })),
    )
  })

  it('shows the overall outcome and each criterion with its outcome and explanation', async () => {
    serveAssessment(testSuitability)
    renderRoute('/saved-jobs/42')

    const panel = await findPanel()
    expect(await within(panel).findByText('Does not match your preferences')).toBeInTheDocument()

    const items = within(panel).getAllByRole('listitem')
    expect(items.map((item) => item.textContent)).toEqual([
      "Contract typeMismatchYour preferences (permanent) do not include the job's contract type (contract).",
      'SalaryMatchThe advertised annual maximum of £60,000 meets your minimum of £50,000.',
      'Target roleUnknownThe job\'s title does not contain any of "Data Scientist", so a match is not confirmed.',
    ])
    expect(within(panel).getByText(/not that you meet the job's requirements/)).toBeInTheDocument()
    expect(within(panel).getByRole('link', { name: 'Edit your preferences' })).toHaveAttribute(
      'href',
      '/profile/edit',
    )
  })

  it.each([
    ['pass', 'Matches your preferences'],
    ['unknown', 'Not enough information to decide'],
  ] as const)('labels an overall %s outcome', async (outcome, label) => {
    serveAssessment({ ...testSuitability, outcome })
    renderRoute('/saved-jobs/42')

    expect(await within(await findPanel()).findByText(label)).toBeInTheDocument()
  })

  it('asks the user to create a profile when they have none', async () => {
    renderRoute('/saved-jobs/42')

    const panel = await findPanel()
    expect(
      await within(panel).findByRole('link', { name: 'Create your professional profile' }),
    ).toHaveAttribute('href', '/profile/edit')
    expect(within(panel).queryByRole('list')).not.toBeInTheDocument()
  })

  it('asks the user to add preferences when none are set', async () => {
    serveAssessment({ outcome: 'unknown', criteria: [] })
    renderRoute('/saved-jobs/42')

    const panel = await findPanel()
    expect(
      await within(panel).findByText(/Your profile has no job preferences/),
    ).toBeInTheDocument()
    expect(within(panel).getByRole('link', { name: 'Add job preferences' })).toHaveAttribute(
      'href',
      '/profile/edit',
    )
    expect(within(panel).queryByText(/Matches your preferences|Not enough information/)).toBeNull()
  })

  it('shows a loading status while the assessment loads', async () => {
    server.use(http.get(suitabilityPath, () => new Promise<never>(() => {})))
    renderRoute('/saved-jobs/42')

    expect(
      await within(await findPanel()).findByText('Checking this job against your preferences…'),
    ).toBeInTheDocument()
  })

  it('reports a failure and retries on request', async () => {
    const user = userEvent.setup()
    let requests = 0
    server.use(
      http.get(suitabilityPath, () => {
        requests += 1
        return requests === 1
          ? HttpResponse.json({ message: 'Server Error' }, { status: 500 })
          : HttpResponse.json({ data: testSuitability })
      }),
    )
    renderRoute('/saved-jobs/42', { queryClient: queryClientWithoutRetries() })

    const panel = await findPanel()
    expect(await within(panel).findByRole('alert')).toHaveTextContent(
      'The suitability assessment could not be loaded.',
    )
    await user.click(within(panel).getByRole('button', { name: 'Retry' }))

    expect(await within(panel).findByText('Does not match your preferences')).toBeInTheDocument()
  })

  it('reports a response in an unexpected format', async () => {
    server.use(http.get(suitabilityPath, () => HttpResponse.json({ data: { outcome: 'maybe' } })))
    renderRoute('/saved-jobs/42')

    expect(await within(await findPanel()).findByRole('alert')).toHaveTextContent(
      'The suitability assessment could not be loaded.',
    )
  })

  it('reloads the assessment when the user returns from another page', async () => {
    let requests = 0
    server.use(
      http.get(suitabilityPath, () => {
        requests += 1
        return HttpResponse.json({
          data: { ...testSuitability, outcome: requests === 1 ? 'fail' : 'pass' },
        })
      }),
    )
    const { router } = renderRoute('/saved-jobs/42')
    expect(
      await within(await findPanel()).findByText('Does not match your preferences'),
    ).toBeInTheDocument()

    await router.navigate('/saved-jobs')
    expect(await screen.findByRole('heading', { name: 'Saved jobs' })).toBeInTheDocument()
    expect(screen.queryByRole('region', { name: 'Suitability' })).not.toBeInTheDocument()
    await router.navigate('/saved-jobs/42')

    expect(
      await within(await findPanel()).findByText('Matches your preferences'),
    ).toBeInTheDocument()
    await waitFor(() => {
      expect(requests).toBe(2)
    })
    expect(screen.queryByText('Does not match your preferences')).not.toBeInTheDocument()
  })
})
