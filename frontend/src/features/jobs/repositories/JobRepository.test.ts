import { http, HttpResponse } from 'msw'
import { describe, expect, it } from 'vitest'
import { testJob, testJobDetail, jobSearchResponse } from '../../../mocks/handlers'
import { server } from '../../../mocks/server'
import { InvalidResponseError } from '../../../shared/api/client'
import { JobRepository, toQueryString } from './JobRepository'

const repository = new JobRepository()

describe('JobRepository.searchJobs', () => {
  it('sends every criterion as a query parameter and returns the page', async () => {
    let requestedUrl: URL | undefined
    server.use(
      http.get('/api/jobs', ({ request }) => {
        requestedUrl = new URL(request.url)
        return HttpResponse.json(
          jobSearchResponse([testJob], { page: 2, total: 26, total_pages: 2 }),
        )
      }),
    )

    const page = await repository.searchJobs({
      keywords: 'php & laravel',
      location: 'Testford',
      distance_miles: 15,
      salary_min: 30000.5,
      salary_max: 60000,
      contract_types: ['permanent', 'temporary'],
      working_hours: ['part_time'],
      page: 2,
    })

    expect(page.meta.page).toBe(2)
    expect(page.data).toEqual([testJob])
    const params = requestedUrl?.searchParams
    expect(params?.get('keywords')).toBe('php & laravel')
    expect(params?.get('location')).toBe('Testford')
    expect(params?.get('distance_miles')).toBe('15')
    expect(params?.get('salary_min')).toBe('30000.5')
    expect(params?.get('salary_max')).toBe('60000')
    expect(params?.getAll('contract_types[]')).toEqual(['permanent', 'temporary'])
    expect(params?.getAll('working_hours[]')).toEqual(['part_time'])
    expect(params?.get('page')).toBe('2')
  })

  it('omits criteria that were not given', () => {
    expect(toQueryString({ keywords: 'php' })).toBe('keywords=php')
  })

  it('rejects a response that does not match the search contract', async () => {
    server.use(
      http.get('/api/jobs', () =>
        HttpResponse.json({ data: [{ ...testJob, salary: { minimum: '45000' } }], meta: {} }),
      ),
    )

    await expect(repository.searchJobs({ keywords: 'php' })).rejects.toBeInstanceOf(
      InvalidResponseError,
    )
  })

  it('rejects a result whose listing URL is not a string', async () => {
    server.use(
      http.get('/api/jobs', () =>
        HttpResponse.json(jobSearchResponse([{ ...testJob, listing_url: 42 } as never])),
      ),
    )

    await expect(repository.searchJobs({ keywords: 'php' })).rejects.toBeInstanceOf(
      InvalidResponseError,
    )
  })

  it('passes provider failures through as API errors', async () => {
    server.use(
      http.get('/api/jobs', () =>
        HttpResponse.json({ message: 'Job search is temporarily unavailable.' }, { status: 503 }),
      ),
    )

    await expect(repository.searchJobs({ keywords: 'php' })).rejects.toMatchObject({ status: 503 })
  })
})

describe('JobRepository.getJob', () => {
  it('returns the job from the data envelope', async () => {
    await expect(repository.getJob('1001')).resolves.toEqual(testJobDetail)
  })

  it('returns null when the job is not available (404)', async () => {
    await expect(repository.getJob('9999')).resolves.toBeNull()
  })

  it('encodes the identifier into the path', async () => {
    let requestedPath = ''
    server.use(
      http.get('/api/jobs/:jobId', ({ request }) => {
        requestedPath = new URL(request.url).pathname
        return HttpResponse.json({ message: 'Missing.' }, { status: 404 })
      }),
    )

    await repository.getJob('a/b?c')

    expect(requestedPath).toBe('/api/jobs/a%2Fb%3Fc')
  })

  it.each<[string, unknown]>([
    ['an unknown contract type', { ...testJobDetail, contract_type: 'freelance' }],
    ['a missing description', { ...testJobDetail, description: null }],
    ['a malformed date', { ...testJobDetail, posted_on: '01/12/2026' }],
    [
      'an unknown salary period',
      { ...testJobDetail, salary: { ...testJobDetail.salary, period: 'fortnight' } },
    ],
  ])('rejects a job with %s', async (_case, job) => {
    server.use(http.get('/api/jobs/:jobId', () => HttpResponse.json({ data: job })))

    await expect(repository.getJob('1001')).rejects.toBeInstanceOf(InvalidResponseError)
  })
})
