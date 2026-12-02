import { describe, expect, it } from 'vitest'
import { demoUser } from '../mocks/handlers'
import { currentUserQueryKey } from '../features/auth/hooks/useAuth'
import { ApiError } from '../shared/api/client'
import { createQueryClient, shouldRetry } from './queryClient'

describe('createQueryClient', () => {
  it('marks the user as signed out when any query fails with 401', async () => {
    const queryClient = createQueryClient()
    queryClient.setQueryData(currentUserQueryKey, demoUser)

    await queryClient
      .query({
        queryKey: ['vacancies'],
        queryFn: () => Promise.reject(new ApiError(401, 'Unauthenticated.')),
        retry: false,
      })
      .catch(() => undefined)

    expect(queryClient.getQueryData(currentUserQueryKey)).toBeNull()
  })

  it('keeps the user signed in for other errors', async () => {
    const queryClient = createQueryClient()
    queryClient.setQueryData(currentUserQueryKey, demoUser)

    await queryClient
      .query({
        queryKey: ['vacancies'],
        queryFn: () => Promise.reject(new ApiError(500, 'Server Error')),
        retry: false,
      })
      .catch(() => undefined)

    expect(queryClient.getQueryData(currentUserQueryKey)).toEqual(demoUser)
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
})
