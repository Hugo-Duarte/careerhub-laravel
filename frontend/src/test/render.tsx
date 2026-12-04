import { QueryClientProvider, type QueryClient } from '@tanstack/react-query'
import { render } from '@testing-library/react'
import type { ReactNode } from 'react'
import {
  createMemoryRouter,
  RouterProvider,
  type InitialEntry,
  type RouteObject,
} from 'react-router'
import { createQueryClient } from '../app/queryClient'
import { routes } from '../app/router'

/** The application's query client with automatic retries switched off, to test error states directly. */
export function queryClientWithoutRetries(): QueryClient {
  const queryClient = createQueryClient()
  const defaults = queryClient.getDefaultOptions()
  queryClient.setDefaultOptions({ ...defaults, queries: { ...defaults.queries, retry: false } })
  return queryClient
}

/** A wrapper providing the given query client; the feature API modules reach MSW through it. */
export function queryClientWrapper(queryClient: QueryClient) {
  return function Wrapper({ children }: { children: ReactNode }) {
    return <QueryClientProvider client={queryClient}>{children}</QueryClientProvider>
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
    wrapper: queryClientWrapper(queryClient),
  })
  return { ...result, router, queryClient }
}
