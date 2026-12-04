import { QueryClientProvider, type QueryClient } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import type { AuthRepositoryContract } from '../features/auth/contracts/AuthRepositoryContract'
import { AuthRepositoryContext } from '../features/auth/hooks/authRepositoryContext'
import type { HealthRepositoryContract } from '../features/health/contracts/HealthRepositoryContract'
import { HealthRepositoryContext } from '../features/health/hooks/healthRepositoryContext'
import type { JobRepositoryContract } from '../features/jobs/contracts/JobRepositoryContract'
import { JobRepositoryContext } from '../features/jobs/hooks/jobRepositoryContext'
import type { ProfileRepositoryContract } from '../features/profile/contracts/ProfileRepositoryContract'
import { ProfileRepositoryContext } from '../features/profile/hooks/profileRepositoryContext'
import type { SavedJobRepositoryContract } from '../features/saved-jobs/contracts/SavedJobRepositoryContract'
import { SavedJobRepositoryContext } from '../features/saved-jobs/hooks/savedJobRepositoryContext'

interface AppProvidersProps {
  queryClient: QueryClient
  authRepository: AuthRepositoryContract
  healthRepository: HealthRepositoryContract
  jobRepository: JobRepositoryContract
  profileRepository: ProfileRepositoryContract
  savedJobRepository: SavedJobRepositoryContract
  children: ReactNode
}

/** Composition root for runtime dependencies (no DI framework, ADR 0003). */
export function AppProviders({
  queryClient,
  authRepository,
  healthRepository,
  jobRepository,
  profileRepository,
  savedJobRepository,
  children,
}: AppProvidersProps) {
  return (
    <QueryClientProvider client={queryClient}>
      <AuthRepositoryContext.Provider value={authRepository}>
        <HealthRepositoryContext.Provider value={healthRepository}>
          <JobRepositoryContext.Provider value={jobRepository}>
            <ProfileRepositoryContext.Provider value={profileRepository}>
              <SavedJobRepositoryContext.Provider value={savedJobRepository}>
                {children}
              </SavedJobRepositoryContext.Provider>
            </ProfileRepositoryContext.Provider>
          </JobRepositoryContext.Provider>
        </HealthRepositoryContext.Provider>
      </AuthRepositoryContext.Provider>
    </QueryClientProvider>
  )
}
