import type { QueryClient } from '@tanstack/react-query'

export const currentUserQueryKey = ['auth', 'currentUser'] as const

const generations = new WeakMap<QueryClient, number>()

export function sessionGeneration(queryClient: QueryClient): number {
  return generations.get(queryClient) ?? 0
}

export function isCurrentSession(queryClient: QueryClient, generation: number): boolean {
  return sessionGeneration(queryClient) === generation
}

/**
 * The current-user query is set to null rather than removed: the route guards
 * observe it and redirect to the login page (clear() would detach them).
 * Pending mutations cannot be cancelled, so the generation lets their late
 * results be discarded instead of repopulating the next session's cache.
 */
export function clearSessionData(queryClient: QueryClient): void {
  generations.set(queryClient, sessionGeneration(queryClient) + 1)
  queryClient.setQueryData(currentUserQueryKey, null)
  queryClient.removeQueries({
    predicate: (query) => query.queryKey[0] !== currentUserQueryKey[0],
  })
  const mutationCache = queryClient.getMutationCache()
  for (const mutation of mutationCache.getAll()) {
    if (mutation.state.status !== 'pending') {
      mutationCache.remove(mutation)
    }
  }
}
