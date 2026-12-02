import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { clearSessionData, currentUserQueryKey } from '../../../shared/session/sessionCache'
import type { AuthenticatedUserDto } from '../dtos/AuthenticatedUserDto'
import type { LoginRequestDto } from '../dtos/LoginRequestDto'
import { useAuthRepository } from './authRepositoryContext'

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
