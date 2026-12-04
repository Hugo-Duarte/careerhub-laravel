import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { RouterProvider } from 'react-router/dom'
import { AppProviders } from './app/AppProviders'
import { createQueryClient } from './app/queryClient'
import { router } from './app/router'
import { AuthRepository } from './features/auth/repositories/AuthRepository'
import { HealthRepository } from './features/health/repositories/HealthRepository'
import { JobRepository } from './features/jobs/repositories/JobRepository'
import { ProfileRepository } from './features/profile/repositories/ProfileRepository'
import { SavedJobRepository } from './features/saved-jobs/repositories/SavedJobRepository'
import './index.css'

const rootElement = document.getElementById('root')
if (rootElement === null) {
  throw new Error('Root element #root not found.')
}

createRoot(rootElement).render(
  <StrictMode>
    <AppProviders
      queryClient={createQueryClient()}
      authRepository={new AuthRepository()}
      healthRepository={new HealthRepository()}
      jobRepository={new JobRepository()}
      profileRepository={new ProfileRepository()}
      savedJobRepository={new SavedJobRepository()}
    >
      <RouterProvider router={router} />
    </AppProviders>
  </StrictMode>,
)
