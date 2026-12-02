import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { AuthenticatedUserDto } from '../dtos/AuthenticatedUserDto'
import type { LoginRequestDto } from '../dtos/LoginRequestDto'
import { useAuthRepository } from './authRepositoryContext'

export const currentUserQueryKey = ['auth', 'currentUser'] as const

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
    onSuccess: (user: AuthenticatedUserDto) => {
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
      // Mark the user as signed out first: the route guards observe this query
      // and redirect to the login page. (clear() would detach those observers.)
      queryClient.setQueryData(currentUserQueryKey, null)
      // Then drop every other cached server response that belonged to the session.
      queryClient.removeQueries({
        predicate: (query) => query.queryKey[0] !== currentUserQueryKey[0],
      })
    },
  })
}
