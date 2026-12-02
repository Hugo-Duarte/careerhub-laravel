import { QueryClientProvider, type QueryClient } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import type { AuthRepositoryContract } from '../features/auth/contracts/AuthRepositoryContract'
import { AuthRepositoryContext } from '../features/auth/hooks/authRepositoryContext'

interface AppProvidersProps {
  queryClient: QueryClient
  authRepository: AuthRepositoryContract
  children: ReactNode
}

/** Composition root for runtime dependencies (no DI framework, ADR 0010). */
export function AppProviders({ queryClient, authRepository, children }: AppProvidersProps) {
  return (
    <QueryClientProvider client={queryClient}>
      <AuthRepositoryContext.Provider value={authRepository}>
        {children}
      </AuthRepositoryContext.Provider>
    </QueryClientProvider>
  )
}
