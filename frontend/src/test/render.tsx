import type { QueryClient } from '@tanstack/react-query'
import { render } from '@testing-library/react'
import type { ReactNode } from 'react'
import {
  createMemoryRouter,
  RouterProvider,
  type InitialEntry,
  type RouteObject,
} from 'react-router'
import { AppProviders } from '../app/AppProviders'
import { createQueryClient } from '../app/queryClient'
import { routes } from '../app/router'
import { AuthRepository } from '../features/auth/repositories/AuthRepository'
import { HealthRepository } from '../features/health/repositories/HealthRepository'
import { JobRepository } from '../features/jobs/repositories/JobRepository'
import { ProfileRepository } from '../features/profile/repositories/ProfileRepository'
import { SavedJobRepository } from '../features/saved-jobs/repositories/SavedJobRepository'

/** The application's query client with automatic retries switched off, to test error states directly. */
export function queryClientWithoutRetries(): QueryClient {
  const queryClient = createQueryClient()
  const defaults = queryClient.getDefaultOptions()
  queryClient.setDefaultOptions({ ...defaults, queries: { ...defaults.queries, retry: false } })
  return queryClient
}

/** A wrapper with the real composition: the given query client and the HTTP repositories backed by MSW. */
export function appProvidersWrapper(queryClient: QueryClient) {
  return function Wrapper({ children }: { children: ReactNode }) {
    return (
      <AppProviders
        queryClient={queryClient}
        authRepository={new AuthRepository()}
        healthRepository={new HealthRepository()}
        jobRepository={new JobRepository()}
        profileRepository={new ProfileRepository()}
        savedJobRepository={new SavedJobRepository()}
      >
        {children}
      </AppProviders>
    )
  }
}

interface RenderRouteOptions {
  routes?: RouteObject[]
  queryClient?: QueryClient
}

/** Renders the application routes (or custom ones) at the given location. */
export function renderRoute(path: InitialEntry, options: RenderRouteOptions = {}) {
  const router = createMemoryRouter(options.routes ?? routes, { initialEntries: [path] })
  const queryClient = options.queryClient ?? createQueryClient()
  const result = render(<RouterProvider router={router} />, {
    wrapper: appProvidersWrapper(queryClient),
  })
  return { ...result, router, queryClient }
}
