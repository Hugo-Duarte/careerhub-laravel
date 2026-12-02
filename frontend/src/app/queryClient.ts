import { MutationCache, QueryCache, QueryClient } from '@tanstack/react-query'
import { ApiError } from '../shared/api/client'
import { clearSessionData } from '../shared/session/sessionCache'

/** Client errors (4xx) are not transient; retry network and server errors once. */
export function shouldRetry(failureCount: number, error: unknown): boolean {
  if (error instanceof ApiError && error.status >= 400 && error.status < 500) {
    return false
  }
  return failureCount < 1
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
      queries: { retry: shouldRetry, refetchOnWindowFocus: false },
    },
  })

  return queryClient
}
