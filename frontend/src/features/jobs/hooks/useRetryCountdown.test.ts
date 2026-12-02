import { act, renderHook } from '@testing-library/react'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { ApiError } from '../../../shared/api/client'
import { useRetryCountdown } from './useRetryCountdown'

describe('useRetryCountdown', () => {
  beforeEach(() => {
    vi.useFakeTimers()
  })

  afterEach(() => {
    vi.useRealTimers()
  })

  it('counts down the Retry-After period from when the error arrived', () => {
    const error = new ApiError(429, 'Too Many Attempts.', null, 3)
    const errorUpdatedAt = Date.now()
    const { result } = renderHook(() => useRetryCountdown(error, errorUpdatedAt))

    expect(result.current).toBe(3)
    act(() => {
      vi.advanceTimersByTime(1000)
    })
    expect(result.current).toBe(2)
    act(() => {
      vi.advanceTimersByTime(2000)
    })
    expect(result.current).toBe(0)
  })

  it('never shows more than the Retry-After period', () => {
    const error = new ApiError(503, 'Unavailable.', null, 5)
    const errorUpdatedAt = Date.now() + 60_000
    const { result } = renderHook(() => useRetryCountdown(error, errorUpdatedAt))

    expect(result.current).toBe(5)
  })

  it.each<[string, unknown]>([
    ['an error without Retry-After', new ApiError(503, 'Unavailable.')],
    ['a non-API error', new Error('Unexpected.')],
    ['no error', null],
  ])('allows retrying at once for %s', (_case, error) => {
    const { result } = renderHook(() => useRetryCountdown(error, Date.now()))

    expect(result.current).toBe(0)
  })
})
