import { http, HttpResponse } from 'msw'
import { describe, expect, it } from 'vitest'
import {
  savedJobsResponse,
  testManualJob,
  testSavedJob,
  toSavedJobSummary,
} from '../../../mocks/fixtures'
import { server } from '../../../mocks/server'
import { ApiError, InvalidResponseError } from '../../../shared/api/client'
import type { ManualJobRequestDto } from '../dtos/SavedJobDto'
import { SavedJobRepository } from './SavedJobRepository'

const repository = new SavedJobRepository()

const manualRequest: ManualJobRequestDto = {
  title: 'Platform Engineer',
  employer_name: null,
  location: null,
  salary: null,
  posted_on: null,
  expires_on: null,
  description: null,
  contract_type: null,
  working_hours: null,
  listing_url: null,
}

describe('SavedJobRepository', () => {
  it('lists a page of saved jobs', async () => {
    let requestedPage: string | null = null
    server.use(
      http.get('/api/saved-jobs', ({ request }) => {
        requestedPage = new URL(request.url).searchParams.get('page')
        return HttpResponse.json(
          savedJobsResponse([testSavedJob], { page: 2, total: 26, total_pages: 2 }),
        )
      }),
    )

    const page = await repository.listSavedJobs(2)

    expect(requestedPage).toBe('2')
    expect(page.data).toEqual([toSavedJobSummary(testSavedJob)])
    expect(page.meta.total_pages).toBe(2)
  })

  it('returns a saved job, or null when it is not found', async () => {
    server.use(
      http.get('/api/saved-jobs/:id', ({ params }) =>
        params.id === '41'
          ? HttpResponse.json({ data: testSavedJob })
          : HttpResponse.json({ message: 'Saved job not found.' }, { status: 404 }),
      ),
    )

    expect(await repository.getSavedJob('41')).toEqual(testSavedJob)
    expect(await repository.getSavedJob('99')).toBeNull()
  })

  it('encodes the id from the URL so it stays one path segment', async () => {
    let requestedPath = ''
    server.use(
      http.get('/api/saved-jobs/*', ({ request }) => {
        requestedPath = new URL(request.url).pathname
        return HttpResponse.json({ message: 'Saved job not found.' }, { status: 404 })
      }),
    )

    expect(await repository.getSavedJob('41/../7?x=1')).toBeNull()
    expect(requestedPath).toBe('/api/saved-jobs/41%2F..%2F7%3Fx%3D1')
  })

  it('creates and replaces manual jobs with the request as the JSON body', async () => {
    const bodies: { method: string; url: string; body: unknown }[] = []
    const record = async ({ request }: { request: Request }) => {
      bodies.push({
        method: request.method,
        url: new URL(request.url).pathname,
        body: await request.json(),
      })
      return HttpResponse.json({ data: testManualJob })
    }
    server.use(http.post('/api/saved-jobs', record), http.put('/api/saved-jobs/:id', record))

    expect(await repository.createManualJob(manualRequest)).toEqual(testManualJob)
    expect(await repository.updateManualJob('42', manualRequest)).toEqual(testManualJob)

    expect(bodies).toEqual([
      { method: 'POST', url: '/api/saved-jobs', body: manualRequest },
      { method: 'PUT', url: '/api/saved-jobs/42', body: manualRequest },
    ])
  })

  it('imports a provider job by sending only its source and id', async () => {
    let body: unknown
    server.use(
      http.post('/api/saved-jobs/imports', async ({ request }) => {
        body = await request.json()
        return HttpResponse.json({ data: testSavedJob }, { status: 201 })
      }),
    )

    expect(await repository.importJob({ source: 'reed', job_id: '1001' })).toEqual(testSavedJob)
    expect(body).toEqual({ source: 'reed', job_id: '1001' })
  })

  it('reports an already saved job as a 409 ApiError', async () => {
    server.use(
      http.post('/api/saved-jobs/imports', () =>
        HttpResponse.json({ message: 'This job is already saved.' }, { status: 409 }),
      ),
    )

    await expect(repository.importJob({ source: 'reed', job_id: '1001' })).rejects.toMatchObject({
      status: 409,
    })
  })

  it('deletes a saved job, and reports a missing one as a 404 ApiError', async () => {
    let deletedPath: string | null = null
    server.use(
      http.delete('/api/saved-jobs/:id', ({ params, request }) => {
        if (params.id !== '41') {
          return HttpResponse.json({ message: 'Saved job not found.' }, { status: 404 })
        }
        deletedPath = new URL(request.url).pathname
        return new HttpResponse(null, { status: 204 })
      }),
    )

    await repository.deleteSavedJob('41')
    expect(deletedPath).toBe('/api/saved-jobs/41')
    await expect(repository.deleteSavedJob('7')).rejects.toBeInstanceOf(ApiError)
  })

  it.each([
    ['an id that is not a number', { ...testSavedJob, id: '41' }],
    ['a missing editable flag', { ...testSavedJob, is_editable: undefined }],
    ['an unknown contract type', { ...testSavedJob, contract_type: 'freelance' }],
    ['an invalid save time', { ...testSavedJob, saved_at: 'yesterday' }],
    [
      'a salary amount as text',
      { ...testSavedJob, salary: { ...testSavedJob.salary, minimum: '45000' } },
    ],
  ])('rejects a saved job response with %s', async (_case, job) => {
    server.use(http.get('/api/saved-jobs/:id', () => HttpResponse.json({ data: job })))

    await expect(repository.getSavedJob('41')).rejects.toBeInstanceOf(InvalidResponseError)
  })

  it('rejects a list response without pagination metadata', async () => {
    server.use(http.get('/api/saved-jobs', () => HttpResponse.json({ data: [] })))

    await expect(repository.listSavedJobs(1)).rejects.toBeInstanceOf(InvalidResponseError)
  })
})
