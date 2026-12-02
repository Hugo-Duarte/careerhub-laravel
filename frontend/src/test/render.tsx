import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render } from '@testing-library/react'
import type { ReactElement } from 'react'
import { createMemoryRouter, RouterProvider, type RouteObject } from 'react-router'
import { AppProviders } from '../app/AppProviders'
import { createQueryClient } from '../app/queryClient'
import { routes } from '../app/router'
import type { AuthRepositoryContract } from '../features/auth/contracts/AuthRepositoryContract'
import { AuthRepository } from '../features/auth/repositories/AuthRepository'
import type { ProfileRepositoryContract } from '../features/profile/contracts/ProfileRepositoryContract'
import { ProfileRepository } from '../features/profile/repositories/ProfileRepository'

function testQueryClient(): QueryClient {
  return new QueryClient({ defaultOptions: { queries: { retry: false } } })
}

export function renderWithQueryClient(ui: ReactElement) {
  return render(<QueryClientProvider client={testQueryClient()}>{ui}</QueryClientProvider>)
}

interface RenderRouteOptions {
  routes?: RouteObject[]
  authRepository?: AuthRepositoryContract
  profileRepository?: ProfileRepositoryContract
  queryClient?: QueryClient
}

/**
 * Renders the application routes (or custom ones) with the real composition:
 * the app's query client and, by default, the HTTP auth repository backed by MSW.
 */
export function renderRoute(path: string, options: RenderRouteOptions = {}) {
  const router = createMemoryRouter(options.routes ?? routes, { initialEntries: [path] })
  const queryClient = options.queryClient ?? createQueryClient()
  const result = render(
    <AppProviders
      queryClient={queryClient}
      authRepository={options.authRepository ?? new AuthRepository()}
      profileRepository={options.profileRepository ?? new ProfileRepository()}
    >
      <RouterProvider router={router} />
    </AppProviders>,
  )
  return { ...result, router, queryClient }
}
