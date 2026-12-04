import { createContext, useContext } from 'react'
import type { SavedJobRepositoryContract } from '../contracts/SavedJobRepositoryContract'

export const SavedJobRepositoryContext = createContext<SavedJobRepositoryContract | null>(null)

export function useSavedJobRepository(): SavedJobRepositoryContract {
  const repository = useContext(SavedJobRepositoryContext)
  if (repository === null) {
    throw new Error(
      'useSavedJobRepository must be used inside a SavedJobRepositoryContext provider.',
    )
  }
  return repository
}
