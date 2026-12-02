import { queryOptions, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { isCurrentSession, sessionGeneration } from '../../../shared/session/sessionCache'
import type { ProfileRepositoryContract } from '../contracts/ProfileRepositoryContract'
import type { ProfessionalProfileDto } from '../dtos/ProfessionalProfileDto'
import { useProfileRepository } from './profileRepositoryContext'

export const profileQueryKey = ['profile'] as const

function profileQuery(repository: ProfileRepositoryContract) {
  return queryOptions({
    queryKey: profileQueryKey,
    queryFn: () => repository.getProfile(),
  })
}

export function useProfile() {
  const repository = useProfileRepository()
  return useQuery(profileQuery(repository))
}

function useSaveProfile(
  save: (
    repository: ProfileRepositoryContract,
    profile: ProfessionalProfileDto,
  ) => Promise<ProfessionalProfileDto>,
) {
  const repository = useProfileRepository()
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (profile: ProfessionalProfileDto) => save(repository, profile),
    onMutate: () => sessionGeneration(queryClient),
    onSuccess: (profile, _request, generation) => {
      if (isCurrentSession(queryClient, generation)) {
        queryClient.setQueryData(profileQuery(repository).queryKey, profile)
      }
    },
  })
}

export function useCreateProfile() {
  return useSaveProfile((repository, profile) => repository.createProfile(profile))
}

export function useUpdateProfile() {
  return useSaveProfile((repository, profile) => repository.updateProfile(profile))
}
