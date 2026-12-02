import { createContext, useContext } from 'react'
import type { AuthRepository } from '../contracts/AuthRepository'

/** Dependency seam: the implementation is provided by the app composition root. */
export const AuthRepositoryContext = createContext<AuthRepository | null>(null)

export function useAuthRepository(): AuthRepository {
  const repository = useContext(AuthRepositoryContext)
  if (repository === null) {
    throw new Error('useAuthRepository must be used inside an AuthRepositoryContext provider.')
  }
  return repository
}
