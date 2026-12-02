import { MutationCache, QueryCache, QueryClient } from '@tanstack/react-query'
import { ApiError, InvalidResponseError, MAXIMUM_RETRY_AFTER_SECONDS } from '../shared/api/client'
import { clearSessionData } from '../shared/session/sessionCache'

/** Client errors (4xx) and invalid responses are not transient; retry network and server errors once. */
export function shouldRetry(failureCount: number, error: unknown): boolean {
  if (error instanceof InvalidResponseError) {
    return false
  }
  if (error instanceof ApiError && error.status >= 400 && error.status < 500) {
    return false
  }
  if (
    error instanceof ApiError &&
    error.retryAfterSeconds !== null &&
    error.retryAfterSeconds > MAXIMUM_RETRY_AFTER_SECONDS
  ) {
    return false
  }
  return failureCount < 1
}

/** Waits as long as the server asked (Retry-After), otherwise backs off exponentially. */
export function retryDelay(failureCount: number, error: unknown): number {
  if (error instanceof ApiError && error.retryAfterSeconds !== null) {
    return error.retryAfterSeconds * 1000
  }
  return Math.min(1000 * 2 ** failureCount, 30_000)
}

export function createQueryClient(): QueryClient {
  // Any 401 means the session has ended: drop its cached data and mark the
  // user as signed out so the route guards send them to the login page.
  const handleUnauthenticated = (error: unknown) => {
    if (error instanceof ApiError && error.status === 401) {
      clearSessionData(queryClient)
    }
  }

  const queryClient: QueryClient = new QueryClient({
    queryCache: new QueryCache({ onError: handleUnauthenticated }),
    mutationCache: new MutationCache({ onError: handleUnauthenticated }),
    defaultOptions: {
      queries: { retry: shouldRetry, retryDelay, refetchOnWindowFocus: false },
    },
  })

  return queryClient
}
