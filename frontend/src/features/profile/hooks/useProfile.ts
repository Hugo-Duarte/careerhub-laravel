import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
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

export function useCreateProfile() {
  const repository = useProfileRepository()
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (profile: ProfessionalProfileDto) => repository.createProfile(profile),
    onSuccess: (profile) => {
      queryClient.setQueryData(profileQueryKey, profile)
    },
  })
}

export function useUpdateProfile() {
  const repository = useProfileRepository()
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (profile: ProfessionalProfileDto) => repository.updateProfile(profile),
    onSuccess: (profile) => {
      queryClient.setQueryData(profileQueryKey, profile)
    },
  })
}
