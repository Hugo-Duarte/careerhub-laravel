import { useMutation, useQuery, useQueryClient, type QueryClient } from '@tanstack/react-query'
import type { AuthenticatedUserDto } from '../dtos/AuthenticatedUserDto'
import type { LoginRequestDto } from '../dtos/LoginRequestDto'
import { useAuthRepository } from './authRepositoryContext'

export const currentUserQueryKey = ['auth', 'currentUser'] as const

/**
 * The current-user query is set to null rather than removed: the route guards
 * observe it and redirect to the login page (clear() would detach them).
 */
export function clearSessionData(queryClient: QueryClient): void {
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

/** The authenticated user (null when signed out). Survives refreshes via the session cookie. */
export function useCurrentUser() {
  const repository = useAuthRepository()
  return useQuery({
    queryKey: currentUserQueryKey,
    queryFn: () => repository.getCurrentUser(),
    retry: false,
    staleTime: Infinity,
  })
}

export function useLogin() {
  const repository = useAuthRepository()
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (request: LoginRequestDto) => repository.login(request),
    // The variables hold the password: drop the mutation as soon as the form unmounts.
    gcTime: 0,
    onSuccess: (user: AuthenticatedUserDto) => {
      clearSessionData(queryClient)
      queryClient.setQueryData(currentUserQueryKey, user)
    },
  })
}

export function useLogout() {
  const repository = useAuthRepository()
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: () => repository.logout(),
    onSuccess: () => {
      clearSessionData(queryClient)
    },
  })
}
