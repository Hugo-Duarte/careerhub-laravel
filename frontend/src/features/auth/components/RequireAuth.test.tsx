import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { describe, expect, it } from 'vitest'
import { testUser } from '../../../mocks/fixtures'
import { signedInHandlers } from '../../../mocks/handlers'
import { server } from '../../../mocks/server'
import { renderRoute } from '../../../test/render'
import { LoginPage } from '../pages/LoginPage'
import { RedirectIfAuthenticated } from './RedirectIfAuthenticated'
import { RequireAuth } from './RequireAuth'

describe('RequireAuth', () => {
  it('shows a loading state while the session is being checked', () => {
    renderRoute('/')

    expect(screen.getByRole('status')).toHaveTextContent('Checking your session…')
  })

  it('redirects guests to the login page', async () => {
    const { router } = renderRoute('/')

    expect(await screen.findByRole('heading', { name: 'Sign in to CareerHub' })).toBeInTheDocument()
    expect(router.state.location.pathname).toBe('/login')
  })

  it('renders the protected page for an authenticated session', async () => {
    server.use(...signedInHandlers())
    renderRoute('/')

    expect(await screen.findByText('Test User')).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'CareerHub' })).toBeInTheDocument()
  })

  it('shows an error with retry when the session cannot be verified', async () => {
    const user = userEvent.setup()
    server.use(http.get('/api/user', () => HttpResponse.error(), { once: true }))
    renderRoute('/')

    const alert = await screen.findByRole('alert')
    expect(alert).toHaveTextContent('could not be verified')

    server.use(...signedInHandlers())
    await user.click(screen.getByRole('button', { name: 'Retry' }))

    expect(await screen.findByText('Test User')).toBeInTheDocument()
  })

  it('returns to the originally requested page after signing in', async () => {
    let signedIn = false
    server.use(
      http.post('/api/auth/login', () => {
        signedIn = true
        return HttpResponse.json({ data: testUser })
      }),
      http.get('/api/user', () =>
        signedIn
          ? HttpResponse.json({ data: testUser })
          : HttpResponse.json({ message: 'Unauthenticated.' }, { status: 401 }),
      ),
    )
    const { router } = renderRoute('/reports?year=2026', {
      routes: [
        {
          element: <RedirectIfAuthenticated />,
          children: [{ path: '/login', element: <LoginPage /> }],
        },
        {
          element: <RequireAuth />,
          children: [{ path: '/reports', element: <h1>Reports</h1> }],
        },
      ],
    })

    const user = userEvent.setup()
    await user.type(await screen.findByLabelText('Email address'), 'test@example.test')
    await user.type(screen.getByLabelText('Password'), 'correct-horse-battery')
    await user.click(screen.getByRole('button', { name: 'Sign in' }))

    expect(await screen.findByRole('heading', { name: 'Reports' })).toBeInTheDocument()
    await waitFor(() => {
      expect(router.state.location.pathname + router.state.location.search).toBe(
        '/reports?year=2026',
      )
    })
  })
})
