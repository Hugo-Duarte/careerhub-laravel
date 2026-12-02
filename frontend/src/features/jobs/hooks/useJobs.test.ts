import { describe, expect, it } from 'vitest'
import { ApiError } from '../../../shared/api/client'
import { shouldRetryJobRequest } from './useJobs'

describe('shouldRetryJobRequest', () => {
  it('retries once when the provider is unavailable and gives a short Retry-After', () => {
    expect(shouldRetryJobRequest(0, new ApiError(503, 'Unavailable.', null, 5))).toBe(true)
    expect(shouldRetryJobRequest(0, new ApiError(503, 'Unavailable.', null, 30))).toBe(true)
    expect(shouldRetryJobRequest(1, new ApiError(503, 'Unavailable.', null, 5))).toBe(false)
  })

  it.each<[string, unknown]>([
    ['a 503 without Retry-After', new ApiError(503, 'Unavailable.')],
    ['a Retry-After over 30 seconds', new ApiError(503, 'Unavailable.', null, 31)],
    ['our own rate limit', new ApiError(429, 'Too Many Attempts.', null, 5)],
    ['an invalid provider response', new ApiError(502, 'Bad Gateway.')],
    ['a network error', new ApiError(0, 'Network.')],
    ['a non-API error', new Error('Unexpected.')],
  ])('does not retry %s', (_case, error) => {
    expect(shouldRetryJobRequest(0, error)).toBe(false)
  })
})
