import { Link, NavLink, Outlet } from 'react-router'
import { UserMenu } from '../features/auth/components/UserMenu'

function navLinkClass({ isActive }: { isActive: boolean }): string {
  return isActive ? 'font-medium text-slate-900 underline' : 'text-slate-700 hover:underline'
}

/** Layout for authenticated pages. */
export function AppLayout() {
  return (
    <>
      <header className="flex items-center justify-between border-b border-slate-200 px-6 py-3">
        <nav aria-label="Main" className="flex items-center gap-6">
          <Link to="/" className="font-semibold">
            CareerHub
          </Link>
          <NavLink to="/jobs" className={navLinkClass}>
            Jobs
          </NavLink>
          <NavLink to="/saved-jobs" className={navLinkClass}>
            Saved jobs
          </NavLink>
          <NavLink to="/applications" className={navLinkClass}>
            Applications
          </NavLink>
          <NavLink to="/profile" className={navLinkClass}>
            Profile
          </NavLink>
        </nav>
        <UserMenu />
      </header>
      <Outlet />
    </>
  )
}
