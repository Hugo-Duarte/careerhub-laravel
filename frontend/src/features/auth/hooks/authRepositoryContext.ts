import { createContext, useContext } from 'react'
import type { AuthRepositoryContract } from '../contracts/AuthRepositoryContract'

/** Dependency seam: the implementation is provided by the app composition root. */
export const AuthRepositoryContext = createContext<AuthRepositoryContract | null>(null)

export function useAuthRepository(): AuthRepositoryContract {
  const repository = useContext(AuthRepositoryContext)
  if (repository === null) {
    throw new Error('useAuthRepository must be used inside an AuthRepositoryContext provider.')
  }
  return repository
}
