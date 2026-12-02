import { createBrowserRouter, type RouteObject } from 'react-router'
import { RedirectIfAuthenticated } from '../features/auth/components/RedirectIfAuthenticated'
import { RequireAuth } from '../features/auth/components/RequireAuth'
import { LoginPage } from '../features/auth/pages/LoginPage'
import { JobDetailPage } from '../features/jobs/pages/JobDetailPage'
import { JobSearchPage } from '../features/jobs/pages/JobSearchPage'
import { EditProfilePage } from '../features/profile/pages/EditProfilePage'
import { ProfilePage } from '../features/profile/pages/ProfilePage'
import { HomePage } from '../pages/HomePage'
import { NotFoundPage } from '../pages/NotFoundPage'
import { AppLayout } from './AppLayout'
import { RouteErrorPage } from './RouteErrorPage'

export const routes: RouteObject[] = [
  {
    errorElement: <RouteErrorPage />,
    children: [
      {
        element: <RedirectIfAuthenticated />,
        children: [{ path: '/login', element: <LoginPage /> }],
      },
      {
        element: <RequireAuth />,
        children: [
          {
            element: <AppLayout />,
            children: [
              { path: '/', element: <HomePage /> },
              { path: '/profile', element: <ProfilePage /> },
              { path: '/profile/edit', element: <EditProfilePage /> },
              { path: '/jobs', element: <JobSearchPage /> },
              { path: '/jobs/:jobId', element: <JobDetailPage /> },
            ],
          },
        ],
      },
      { path: '*', element: <NotFoundPage /> },
    ],
  },
]

export const router = createBrowserRouter(routes)
