import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { isCurrentSession, sessionGeneration } from '../../../shared/session/sessionCache'
import type { ProfessionalProfileDto } from '../dtos/ProfessionalProfileDto'
import { useProfileRepository } from './profileRepositoryContext'

export const profileQueryKey = ['profile'] as const

export function useProfile() {
  const repository = useProfileRepository()
  return useQuery({
    queryKey: profileQueryKey,
    queryFn: () => repository.getProfile(),
  })
}

function useSaveProfile(
  save: (profile: ProfessionalProfileDto) => Promise<ProfessionalProfileDto>,
) {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: save,
    onMutate: () => sessionGeneration(queryClient),
    onSuccess: (profile, _request, generation) => {
      if (isCurrentSession(queryClient, generation)) {
        queryClient.setQueryData(profileQueryKey, profile)
      }
    },
  })
}

export function useCreateProfile() {
  const repository = useProfileRepository()
  return useSaveProfile((profile) => repository.createProfile(profile))
}

export function useUpdateProfile() {
  const repository = useProfileRepository()
  return useSaveProfile((profile) => repository.updateProfile(profile))
}
