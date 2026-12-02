import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { RouterProvider } from 'react-router/dom'
import { AppProviders } from './app/AppProviders'
import { createQueryClient } from './app/queryClient'
import { router } from './app/router'
import { HttpAuthRepository } from './features/auth/repositories/HttpAuthRepository'
import './index.css'

const rootElement = document.getElementById('root')
if (rootElement === null) {
  throw new Error('Root element #root not found.')
}

createRoot(rootElement).render(
  <StrictMode>
    <AppProviders queryClient={createQueryClient()} authRepository={new HttpAuthRepository()}>
      <RouterProvider router={router} />
    </AppProviders>
  </StrictMode>,
)
