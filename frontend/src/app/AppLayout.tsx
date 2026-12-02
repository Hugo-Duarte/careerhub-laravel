import { Link, Outlet } from 'react-router'
import { UserMenu } from '../features/auth/components/UserMenu'

/** Layout for authenticated pages. */
export function AppLayout() {
  return (
    <>
      <header className="flex items-center justify-between border-b border-slate-200 px-6 py-3">
        <Link to="/" className="font-semibold">
          CareerHub
        </Link>
        <UserMenu />
      </header>
      <Outlet />
    </>
  )
}
