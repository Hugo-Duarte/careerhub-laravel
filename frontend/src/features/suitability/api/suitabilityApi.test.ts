import { http, HttpResponse } from 'msw'
import { describe, expect, it } from 'vitest'
import { profileRequiredResponse, testSuitability } from '../../../mocks/fixtures'
import { server } from '../../../mocks/server'
import { ApiError, InvalidResponseError } from '../../../shared/api/client'
import { getSavedJobSuitability } from './suitabilityApi'

const path = '/api/saved-jobs/:id/suitability'

function serve(body: object, status = 200) {
  server.use(http.get(path, () => HttpResponse.json(body, { status })))
}

describe('suitabilityApi', () => {
  it('returns the assessment of a saved job', async () => {
    let requestedId: unknown = null
    server.use(
      http.get(path, ({ params }) => {
        requestedId = params.id
        return HttpResponse.json({ data: testSuitability })
      }),
    )

    await expect(getSavedJobSuitability('42')).resolves.toEqual(testSuitability)
    expect(requestedId).toBe('42')
  })

  it('accepts an assessment with no configured criteria', async () => {
    serve({ data: { outcome: 'unknown', criteria: [] } })

    await expect(getSavedJobSuitability('42')).resolves.toEqual({
      outcome: 'unknown',
      criteria: [],
    })
  })

  it('returns null when the user has no profile', async () => {
    serve(profileRequiredResponse, 409)

    await expect(getSavedJobSuitability('42')).resolves.toBeNull()
  })

  it('rejects with an ApiError when the job is not found', async () => {
    serve({ message: 'Saved job not found.' }, 404)

    await expect(getSavedJobSuitability('42')).rejects.toMatchObject({
      constructor: ApiError,
      status: 404,
    })
  })

  const [contractType, salary, targetRole] = testSuitability.criteria

  it.each([
    ['an unknown overall outcome', { ...testSuitability, outcome: 'maybe' }],
    [
      'an unknown criterion',
      { ...testSuitability, criteria: [{ ...contractType, criterion: 'skills' }] },
    ],
    ['an unknown reason', { ...testSuitability, criteria: [{ ...contractType, reason: 'other' }] }],
    [
      'a missing explanation',
      { ...testSuitability, criteria: [{ ...contractType, explanation: null }] },
    ],
    [
      'evidence of another criterion',
      { ...testSuitability, criteria: [{ ...contractType, evidence: salary.evidence }] },
    ],
    [
      'a salary amount given as text',
      {
        ...testSuitability,
        criteria: [{ ...salary, evidence: { ...salary.evidence, annual_maximum: '60000' } }],
      },
    ],
    [
      'phrase evidence without the matched key',
      {
        ...testSuitability,
        criteria: [{ ...targetRole, evidence: { job: null, preferences: [] } }],
      },
    ],
  ])('rejects a response with %s', async (_case, data) => {
    serve({ data })

    await expect(getSavedJobSuitability('42')).rejects.toBeInstanceOf(InvalidResponseError)
  })
})
