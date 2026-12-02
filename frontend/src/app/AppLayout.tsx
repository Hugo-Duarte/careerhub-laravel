import { Link, Outlet } from 'react-router'
import { UserMenu } from '../features/auth/components/UserMenu'

/** Layout for authenticated pages. */
export function AppLayout() {
  return (
    <>
      <header className="flex items-center justify-between border-b border-slate-200 px-6 py-3">
        <nav aria-label="Main" className="flex items-center gap-6">
          <Link to="/" className="font-semibold">
            CareerHub
          </Link>
          <Link to="/jobs" className="text-slate-700 hover:underline">
            Jobs
          </Link>
          <Link to="/profile" className="text-slate-700 hover:underline">
            Profile
          </Link>
        </nav>
        <UserMenu />
      </header>
      <Outlet />
    </>
  )
}
