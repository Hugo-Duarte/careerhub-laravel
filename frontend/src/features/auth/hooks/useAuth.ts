import { queryOptions, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { clearSessionData, currentUserQueryKey } from '../../../shared/session/sessionCache'
import { getCurrentUser, login, logout } from '../api/authApi'
import type { AuthenticatedUserDto } from '../dtos/AuthenticatedUserDto'

const currentUserQuery = queryOptions({
  queryKey: currentUserQueryKey,
  queryFn: getCurrentUser,
  retry: false,
  staleTime: Infinity,
})

/** The authenticated user (null when signed out). Survives refreshes via the session cookie. */
export function useCurrentUser() {
  return useQuery(currentUserQuery)
}

export function useLogin() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: login,
    // The variables hold the password: drop the mutation as soon as the form unmounts.
    gcTime: 0,
    onSuccess: (user: AuthenticatedUserDto) => {
      clearSessionData(queryClient)
      queryClient.setQueryData(currentUserQuery.queryKey, user)
    },
  })
}

export function useLogout() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: logout,
    onSuccess: () => {
      clearSessionData(queryClient)
    },
  })
}
