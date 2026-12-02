import { useEffect, useState } from 'react'
import { ApiError } from '../../../shared/api/client'

/** Whole seconds left before the server's Retry-After period ends; 0 when retrying is allowed. */
export function useRetryCountdown(error: unknown, errorUpdatedAt: number): number {
  const retryAfterSeconds = error instanceof ApiError ? (error.retryAfterSeconds ?? 0) : 0
  const retryAt = errorUpdatedAt + retryAfterSeconds * 1000
  const [now, setNow] = useState(() => Date.now())

  useEffect(() => {
    if (retryAfterSeconds === 0) {
      return
    }
    const timer = setInterval(() => {
      const current = Date.now()
      setNow(current)
      if (current >= retryAt) {
        clearInterval(timer)
      }
    }, 250)
    return () => {
      clearInterval(timer)
    }
  }, [retryAt, retryAfterSeconds])

  return Math.min(retryAfterSeconds, Math.max(0, Math.ceil((retryAt - now) / 1000)))
}
