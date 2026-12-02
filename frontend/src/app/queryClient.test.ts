import { describe, expect, it } from 'vitest'
import { testUser } from '../mocks/handlers'
import { currentUserQueryKey } from '../shared/session/sessionCache'
import { ApiError, InvalidResponseError } from '../shared/api/client'
import { createQueryClient, retryDelay, shouldRetry } from './queryClient'

describe('createQueryClient', () => {
  it('signs the user out and drops cached session data when any query fails with 401', async () => {
    const queryClient = createQueryClient()
    queryClient.setQueryData(currentUserQueryKey, testUser)
    queryClient.setQueryData(['profile'], { headline: 'Private' })

    await queryClient
      .query({
        queryKey: ['vacancies'],
        queryFn: () => Promise.reject(new ApiError(401, 'Unauthenticated.')),
        retry: false,
      })
      .catch(() => undefined)

    expect(queryClient.getQueryData(currentUserQueryKey)).toBeNull()
    expect(queryClient.getQueryData(['profile'])).toBeUndefined()
  })

  it('signs the user out and drops cached session data when a mutation fails with 401', async () => {
    const queryClient = createQueryClient()
    queryClient.setQueryData(currentUserQueryKey, testUser)
    queryClient.setQueryData(['profile'], { headline: 'Private' })

    await queryClient
      .getMutationCache()
      .build(queryClient, {
        mutationFn: () => Promise.reject(new ApiError(401, 'Unauthenticated.')),
      })
      .execute(undefined)
      .catch(() => undefined)

    expect(queryClient.getQueryData(currentUserQueryKey)).toBeNull()
    expect(queryClient.getQueryData(['profile'])).toBeUndefined()
  })

  it('keeps the user signed in and their cached data for other errors', async () => {
    const queryClient = createQueryClient()
    queryClient.setQueryData(currentUserQueryKey, testUser)
    queryClient.setQueryData(['profile'], { headline: 'Private' })

    await queryClient
      .query({
        queryKey: ['vacancies'],
        queryFn: () => Promise.reject(new ApiError(500, 'Server Error')),
        retry: false,
      })
      .catch(() => undefined)

    expect(queryClient.getQueryData(currentUserQueryKey)).toEqual(testUser)
    expect(queryClient.getQueryData(['profile'])).toEqual({ headline: 'Private' })
  })
})

describe('shouldRetry', () => {
  it('does not retry client errors', () => {
    expect(shouldRetry(0, new ApiError(401, 'Unauthenticated.'))).toBe(false)
    expect(shouldRetry(0, new ApiError(422, 'Invalid.'))).toBe(false)
  })

  it('retries network and server errors once', () => {
    expect(shouldRetry(0, new ApiError(0, 'Network.'))).toBe(true)
    expect(shouldRetry(0, new ApiError(503, 'Unavailable.'))).toBe(true)
    expect(shouldRetry(1, new ApiError(503, 'Unavailable.'))).toBe(false)
  })

  it('does not retry a response that does not match the API contract', () => {
    expect(shouldRetry(0, new InvalidResponseError('Unexpected job response.', {}))).toBe(false)
  })

  it('does not retry automatically when the server asks to wait longer than 30 seconds', () => {
    expect(shouldRetry(0, new ApiError(503, 'Unavailable.', null, 30))).toBe(true)
    expect(shouldRetry(0, new ApiError(503, 'Unavailable.', null, 31))).toBe(false)
  })
})

describe('retryDelay', () => {
  it('waits for the Retry-After period when the server gives one', () => {
    expect(retryDelay(0, new ApiError(503, 'Unavailable.', null, 7))).toBe(7000)
    expect(retryDelay(0, new ApiError(503, 'Unavailable.', null, 0))).toBe(0)
  })

  it('backs off exponentially otherwise', () => {
    expect(retryDelay(0, new ApiError(503, 'Unavailable.'))).toBe(1000)
    expect(retryDelay(2, new ApiError(0, 'Network.'))).toBe(4000)
    expect(retryDelay(10, new Error('x'))).toBe(30_000)
  })
})
