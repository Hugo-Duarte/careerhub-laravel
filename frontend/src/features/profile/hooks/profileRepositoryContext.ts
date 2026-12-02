import { createContext, useContext } from 'react'
import type { ProfileRepositoryContract } from '../contracts/ProfileRepositoryContract'

export const ProfileRepositoryContext = createContext<ProfileRepositoryContract | null>(null)

export function useProfileRepository(): ProfileRepositoryContract {
  const repository = useContext(ProfileRepositoryContext)
  if (repository === null) {
    throw new Error('useProfileRepository must be used inside a ProfileRepositoryContext provider.')
  }
  return repository
}
