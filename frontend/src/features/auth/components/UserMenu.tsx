import { useCurrentUser, useLogout } from '../hooks/useAuth'

/** Signed-in user's name and the sign-out action. */
export function UserMenu() {
  const { data: user } = useCurrentUser()
  const logout = useLogout()

  if (!user) {
    return null
  }

  return (
    <div className="flex items-center gap-3">
      <span>
        Signed in as <strong>{user.name}</strong>
      </span>
      <button
        type="button"
        onClick={() => {
          logout.mutate()
        }}
        disabled={logout.isPending}
        className="rounded border border-slate-300 px-3 py-1 disabled:opacity-50"
      >
        {logout.isPending ? 'Signing out…' : 'Sign out'}
      </button>
      {logout.isError && (
        <span role="alert" className="text-red-700">
          Sign-out failed. Please try again.
        </span>
      )}
    </div>
  )
}
