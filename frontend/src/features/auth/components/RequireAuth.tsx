import { Navigate, Outlet, useLocation } from 'react-router'
import { ErrorAlert } from '../../../shared/components/ErrorAlert'
import { LoadingStatus } from '../../../shared/components/LoadingStatus'
import { useCurrentUser } from '../hooks/useAuth'

/** Route guard: renders protected child routes only for an authenticated session. */
export function RequireAuth() {
  const { data: user, isPending, isError, isFetching, refetch } = useCurrentUser()
  const location = useLocation()

  if (isPending) {
    return <LoadingStatus className="p-6">Checking your session…</LoadingStatus>
  }

  if (isError) {
    return (
      <ErrorAlert className="m-6" onRetry={() => void refetch()} isRetrying={isFetching}>
        Your session could not be verified because the CareerHub API could not be reached.
      </ErrorAlert>
    )
  }

  if (user === null) {
    return <Navigate to="/login" replace state={{ from: location }} />
  }

  return <Outlet />
}
