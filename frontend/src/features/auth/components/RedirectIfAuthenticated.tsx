import { Navigate, Outlet, useLocation } from 'react-router'
import { LoadingStatus } from '../../../shared/components/LoadingStatus'
import { useCurrentUser } from '../hooks/useAuth'

/** The path a guest was redirected from by RequireAuth, if any. */
function intendedPath(state: unknown): string {
  if (typeof state === 'object' && state !== null && 'from' in state) {
    const from = state.from
    if (typeof from === 'object' && from !== null && 'pathname' in from) {
      const { pathname, search, hash } = from as {
        pathname: unknown
        search?: unknown
        hash?: unknown
      }
      if (typeof pathname === 'string' && pathname.startsWith('/') && !pathname.startsWith('//')) {
        return (
          pathname +
          (typeof search === 'string' ? search : '') +
          (typeof hash === 'string' ? hash : '')
        )
      }
    }
  }
  return '/'
}

/** Route guard for guest-only pages (login): authenticated users continue to their destination. */
export function RedirectIfAuthenticated() {
  const { data: user, isPending } = useCurrentUser()
  const location = useLocation()

  if (isPending) {
    return <LoadingStatus className="p-6">Checking your session…</LoadingStatus>
  }

  if (user) {
    return <Navigate to={intendedPath(location.state)} replace />
  }

  return <Outlet />
}
