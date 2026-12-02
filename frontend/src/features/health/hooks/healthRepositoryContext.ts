import { createContext, useContext } from 'react'
import type { HealthRepositoryContract } from '../contracts/HealthRepositoryContract'

export const HealthRepositoryContext = createContext<HealthRepositoryContract | null>(null)

export function useHealthRepository(): HealthRepositoryContract {
  const repository = useContext(HealthRepositoryContext)
  if (repository === null) {
    throw new Error('useHealthRepository must be used inside a HealthRepositoryContext provider.')
  }
  return repository
}
