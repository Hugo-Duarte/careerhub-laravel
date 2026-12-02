import { Navigate, Outlet, useLocation } from 'react-router'
import { useCurrentUser } from '../hooks/useAuth'

/** Route guard: renders protected child routes only for an authenticated session. */
export function RequireAuth() {
  const { data: user, isPending, isError, isFetching, refetch } = useCurrentUser()
  const location = useLocation()

  if (isPending) {
    return (
      <p role="status" className="p-6 text-slate-500">
        Checking your session…
      </p>
    )
  }

  if (isError) {
    return (
      <div role="alert" className="m-6 rounded border border-red-300 bg-red-50 p-4 text-red-800">
        <p>Your session could not be verified because the CareerHub API could not be reached.</p>
        <button
          type="button"
          onClick={() => void refetch()}
          disabled={isFetching}
          className="mt-2 rounded bg-red-700 px-3 py-1 text-white disabled:opacity-50"
        >
          Retry
        </button>
      </div>
    )
  }

  if (user === null) {
    return <Navigate to="/login" replace state={{ from: location }} />
  }

  return <Outlet />
}
