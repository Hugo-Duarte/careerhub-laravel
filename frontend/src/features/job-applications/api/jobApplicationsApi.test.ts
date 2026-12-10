import { http, HttpResponse } from 'msw'
import { describe, expect, it } from 'vitest'
import {
  applicationChangedResponse,
  jobApplicationsResponse,
  testApplication,
} from '../../../mocks/fixtures'
import { server } from '../../../mocks/server'
import { ApiError, InvalidResponseError } from '../../../shared/api/client'
import type { JobApplicationRequestDto } from '../dtos/JobApplicationDto'
import {
  deleteJobApplication,
  getJobApplication,
  listJobApplications,
  trackJobApplication,
  updateJobApplication,
} from './jobApplicationsApi'

const path = '/api/saved-jobs/42/application'

const request: JobApplicationRequestDto = {
  status: 'applied',
  applied_on: '2026-12-01',
  follow_up_on: null,
  notes: null,
}

describe('jobApplicationsApi', () => {
  it('lists a page of applications with an optional status filter', async () => {
    const queries: string[] = []
    server.use(
      http.get('/api/job-applications', ({ request: received }) => {
        queries.push(new URL(received.url).search)
        return HttpResponse.json(jobApplicationsResponse())
      }),
    )

    const page = await listJobApplications(2, 'interviewing')
    await listJobApplications(1, null)

    expect(queries).toEqual(['?page=2&status=interviewing', '?page=1'])
    expect(page.data[0]?.job.title).toBe('Platform Engineer')
  })

  it('rejects a list that is not in the documented format', async () => {
    const body = jobApplicationsResponse()
    server.use(
      http.get('/api/job-applications', () =>
        HttpResponse.json({ ...body, data: [{ ...body.data[0], job: null }] }),
      ),
    )

    await expect(listJobApplications(1, null)).rejects.toBeInstanceOf(InvalidResponseError)
  })

  it('returns the application tracked for a saved job', async () => {
    server.use(http.get(path, () => HttpResponse.json({ data: testApplication })))

    await expect(getJobApplication('42')).resolves.toEqual(testApplication)
  })

  it('returns null when no application is tracked', async () => {
    await expect(getJobApplication('42')).resolves.toBeNull()
  })

  it.each([
    ['an unknown status', { status: 'ghosted' }],
    ['a date in another format', { applied_on: '01/12/2026' }],
    ['a version that is not an integer', { version: '2' }],
  ])('rejects an application with %s', async (_case, override) => {
    server.use(
      http.get(path, () => HttpResponse.json({ data: { ...testApplication, ...override } })),
    )

    await expect(getJobApplication('42')).rejects.toBeInstanceOf(InvalidResponseError)
  })

  it('tracks an application with a POST of the request', async () => {
    let body: unknown = null
    server.use(
      http.post(path, async ({ request: received }) => {
        body = await received.json()
        return HttpResponse.json({ data: { ...testApplication, version: 1 } }, { status: 201 })
      }),
    )

    await expect(trackJobApplication('42', request)).resolves.toMatchObject({ version: 1 })
    expect(body).toEqual(request)
  })

  it('updates with the version it read and surfaces a conflict', async () => {
    let body: unknown = null
    server.use(
      http.put(path, async ({ request: received }) => {
        body = await received.json()
        return HttpResponse.json(applicationChangedResponse, { status: 409 })
      }),
    )

    const error: unknown = await updateJobApplication('42', {
      ...request,
      id: 7,
      version: 2,
    }).catch((caught: unknown) => caught)

    expect(body).toEqual({ ...request, id: 7, version: 2 })
    expect(error).toBeInstanceOf(ApiError)
    expect((error as ApiError).status).toBe(409)
  })

  it('deletes the application', async () => {
    let deleted = false
    server.use(
      http.delete(path, () => {
        deleted = true
        return new HttpResponse(null, { status: 204 })
      }),
    )

    await deleteJobApplication('42')

    expect(deleted).toBe(true)
  })
})
