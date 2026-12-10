import { createBrowserRouter, type RouteObject } from 'react-router'
import { RedirectIfAuthenticated } from '../features/auth/components/RedirectIfAuthenticated'
import { RequireAuth } from '../features/auth/components/RequireAuth'
import { LoginPage } from '../features/auth/pages/LoginPage'
import { JobDetailPage } from '../features/jobs/pages/JobDetailPage'
import { JobApplicationsPage } from '../features/job-applications/pages/JobApplicationsPage'
import { JobSearchPage } from '../features/jobs/pages/JobSearchPage'
import { EditManualJobPage } from '../features/saved-jobs/pages/EditManualJobPage'
import { NewManualJobPage } from '../features/saved-jobs/pages/NewManualJobPage'
import { SavedJobDetailPage } from '../features/saved-jobs/pages/SavedJobDetailPage'
import { SavedJobsPage } from '../features/saved-jobs/pages/SavedJobsPage'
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
              { path: '/saved-jobs', element: <SavedJobsPage /> },
              { path: '/saved-jobs/new', element: <NewManualJobPage /> },
              { path: '/saved-jobs/:savedJobId', element: <SavedJobDetailPage /> },
              { path: '/saved-jobs/:savedJobId/edit', element: <EditManualJobPage /> },
              { path: '/applications', element: <JobApplicationsPage /> },
            ],
          },
        ],
      },
      { path: '*', element: <NotFoundPage /> },
    ],
  },
]

export const router = createBrowserRouter(routes)
