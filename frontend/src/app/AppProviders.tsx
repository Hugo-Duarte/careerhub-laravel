import { QueryClientProvider, type QueryClient } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import type { AuthRepositoryContract } from '../features/auth/contracts/AuthRepositoryContract'
import { AuthRepositoryContext } from '../features/auth/hooks/authRepositoryContext'
import type { HealthRepositoryContract } from '../features/health/contracts/HealthRepositoryContract'
import { HealthRepositoryContext } from '../features/health/hooks/healthRepositoryContext'
import type { ProfileRepositoryContract } from '../features/profile/contracts/ProfileRepositoryContract'
import { ProfileRepositoryContext } from '../features/profile/hooks/profileRepositoryContext'

interface AppProvidersProps {
  queryClient: QueryClient
  authRepository: AuthRepositoryContract
  healthRepository: HealthRepositoryContract
  profileRepository: ProfileRepositoryContract
  children: ReactNode
}

/** Composition root for runtime dependencies (no DI framework, ADR 0010). */
export function AppProviders({
  queryClient,
  authRepository,
  healthRepository,
  profileRepository,
  children,
}: AppProvidersProps) {
  return (
    <QueryClientProvider client={queryClient}>
      <AuthRepositoryContext.Provider value={authRepository}>
        <HealthRepositoryContext.Provider value={healthRepository}>
          <ProfileRepositoryContext.Provider value={profileRepository}>
            {children}
          </ProfileRepositoryContext.Provider>
        </HealthRepositoryContext.Provider>
      </AuthRepositoryContext.Provider>
    </QueryClientProvider>
  )
}
