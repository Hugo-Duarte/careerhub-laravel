import { Button } from '../../../shared/components/Button'
import { useCurrentUser, useLogout } from '../hooks/useAuth'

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
      <Button
        onClick={() => {
          logout.mutate()
        }}
        disabled={logout.isPending}
      >
        {logout.isPending ? 'Signing out…' : 'Sign out'}
      </Button>
      {logout.isError && (
        <span role="alert" className="text-red-700">
          Sign-out failed. Please try again.
        </span>
      )}
    </div>
  )
}
