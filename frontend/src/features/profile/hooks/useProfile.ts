import { queryOptions, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { isCurrentSession, sessionGeneration } from '../../../shared/session/sessionCache'
import { createProfile, getProfile, updateProfile } from '../api/profileApi'
import type { ProfessionalProfileDto } from '../dtos/ProfessionalProfileDto'

export const profileQueryKey = ['profile'] as const

const profileQuery = queryOptions({ queryKey: profileQueryKey, queryFn: getProfile })

export function useProfile() {
  return useQuery(profileQuery)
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
        queryClient.setQueryData(profileQuery.queryKey, profile)
      }
    },
  })
}

export function useCreateProfile() {
  return useSaveProfile(createProfile)
}

export function useUpdateProfile() {
  return useSaveProfile(updateProfile)
}
