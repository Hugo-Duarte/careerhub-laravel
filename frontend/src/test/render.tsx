import { QueryClient } from '@tanstack/react-query'
import { render } from '@testing-library/react'
import type { ReactElement } from 'react'
import {
  createMemoryRouter,
  RouterProvider,
  type InitialEntry,
  type RouteObject,
} from 'react-router'
import { AppProviders } from '../app/AppProviders'
import { createQueryClient } from '../app/queryClient'
import { routes } from '../app/router'
import type { AuthRepositoryContract } from '../features/auth/contracts/AuthRepositoryContract'
import { AuthRepository } from '../features/auth/repositories/AuthRepository'
import type { HealthRepositoryContract } from '../features/health/contracts/HealthRepositoryContract'
import { HealthRepository } from '../features/health/repositories/HealthRepository'
import type { JobRepositoryContract } from '../features/jobs/contracts/JobRepositoryContract'
import { JobRepository } from '../features/jobs/repositories/JobRepository'
import type { ProfileRepositoryContract } from '../features/profile/contracts/ProfileRepositoryContract'
import { ProfileRepository } from '../features/profile/repositories/ProfileRepository'

function testQueryClient(): QueryClient {
  return new QueryClient({ defaultOptions: { queries: { retry: false } } })
}

export function renderWithProviders(ui: ReactElement) {
  return render(
    <AppProviders
      queryClient={testQueryClient()}
      authRepository={new AuthRepository()}
      healthRepository={new HealthRepository()}
      jobRepository={new JobRepository()}
      profileRepository={new ProfileRepository()}
    >
      {ui}
    </AppProviders>,
  )
}

interface RenderRouteOptions {
  routes?: RouteObject[]
  authRepository?: AuthRepositoryContract
  healthRepository?: HealthRepositoryContract
  jobRepository?: JobRepositoryContract
  profileRepository?: ProfileRepositoryContract
  queryClient?: QueryClient
}

/**
 * Renders the application routes (or custom ones) with the real composition:
 * the app's query client and, by default, the HTTP repositories backed by MSW.
 */
export function renderRoute(path: InitialEntry, options: RenderRouteOptions = {}) {
  const router = createMemoryRouter(options.routes ?? routes, { initialEntries: [path] })
  const queryClient = options.queryClient ?? createQueryClient()
  const result = render(
    <AppProviders
      queryClient={queryClient}
      authRepository={options.authRepository ?? new AuthRepository()}
      healthRepository={options.healthRepository ?? new HealthRepository()}
      jobRepository={options.jobRepository ?? new JobRepository()}
      profileRepository={options.profileRepository ?? new ProfileRepository()}
    >
      <RouterProvider router={router} />
    </AppProviders>,
  )
  return { ...result, router, queryClient }
}
