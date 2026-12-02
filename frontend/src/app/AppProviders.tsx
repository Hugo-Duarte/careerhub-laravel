import { QueryClientProvider, type QueryClient } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import type { AuthRepositoryContract } from '../features/auth/contracts/AuthRepositoryContract'
import { AuthRepositoryContext } from '../features/auth/hooks/authRepositoryContext'
import type { ProfileRepositoryContract } from '../features/profile/contracts/ProfileRepositoryContract'
import { ProfileRepositoryContext } from '../features/profile/hooks/profileRepositoryContext'

interface AppProvidersProps {
  queryClient: QueryClient
  authRepository: AuthRepositoryContract
  profileRepository: ProfileRepositoryContract
  children: ReactNode
}

/** Composition root for runtime dependencies (no DI framework, ADR 0010). */
export function AppProviders({
  queryClient,
  authRepository,
  profileRepository,
  children,
}: AppProvidersProps) {
  return (
    <QueryClientProvider client={queryClient}>
      <AuthRepositoryContext.Provider value={authRepository}>
        <ProfileRepositoryContext.Provider value={profileRepository}>
          {children}
        </ProfileRepositoryContext.Provider>
      </AuthRepositoryContext.Provider>
    </QueryClientProvider>
  )
}
