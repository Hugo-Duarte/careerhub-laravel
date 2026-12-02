import { createContext, useContext } from 'react'
import type { JobRepositoryContract } from '../contracts/JobRepositoryContract'

export const JobRepositoryContext = createContext<JobRepositoryContract | null>(null)

export function useJobRepository(): JobRepositoryContract {
  const repository = useContext(JobRepositoryContext)
  if (repository === null) {
    throw new Error('useJobRepository must be used inside a JobRepositoryContext provider.')
  }
  return repository
}
