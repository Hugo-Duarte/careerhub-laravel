import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { delay, http, HttpResponse } from 'msw'
import { describe, expect, it } from 'vitest'
import { testUser } from '../../../mocks/fixtures'
import { server } from '../../../mocks/server'
import { createQueryClient } from '../../../app/queryClient'
import { renderRoute } from '../../../test/render'

async function fillAndSubmit(email = 'test@example.test', password = 'correct-horse-battery') {
  const user = userEvent.setup()
  await user.type(await screen.findByLabelText('Email address'), email)
  await user.type(screen.getByLabelText('Password'), password)
  await user.click(screen.getByRole('button', { name: 'Sign in' }))
}

function signInSucceeds() {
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
}

describe('LoginPage', () => {
  it('renders an accessible sign-in form', async () => {
    renderRoute('/login')

    expect(await screen.findByRole('heading', { name: 'Sign in to CareerHub' })).toBeInTheDocument()
    expect(screen.getByLabelText('Email address')).toHaveAttribute('autocomplete', 'username')
    expect(screen.getByLabelText('Password')).toHaveAttribute('type', 'password')
  })

  it('signs in with valid credentials and shows the home page', async () => {
    signInSucceeds()
    renderRoute('/login')

    await fillAndSubmit()

    expect(await screen.findByText('Test User')).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'CareerHub' })).toBeInTheDocument()
  })

  it('does not retain the password in the mutation cache after signing in', async () => {
    signInSucceeds()
    const { queryClient } = renderRoute('/login')

    await fillAndSubmit()

    expect(await screen.findByText('Test User')).toBeInTheDocument()
    await waitFor(() => {
      expect(queryClient.getMutationCache().getAll()).toHaveLength(0)
    })
  })

  it('drops cached data from a previous session when signing in', async () => {
    signInSucceeds()
    const queryClient = createQueryClient()
    queryClient.setQueryData(['profile'], { headline: 'Previous user' })
    renderRoute('/login', { queryClient })

    await fillAndSubmit()

    expect(await screen.findByText('Test User')).toBeInTheDocument()
    expect(queryClient.getQueryData(['profile'])).toBeUndefined()
  })

  it('shows the generic error for invalid credentials and stays on the login page', async () => {
    renderRoute('/login')

    await fillAndSubmit('test@example.test', 'wrong-password')

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'These credentials do not match our records.',
    )
    expect(screen.getByLabelText('Password')).toHaveValue('')
    expect(screen.getByLabelText('Email address')).toHaveValue('test@example.test')
    expect(screen.getByRole('heading', { name: 'Sign in to CareerHub' })).toBeInTheDocument()
  })

  it('explains when sign-in attempts are rate limited', async () => {
    server.use(
      http.post('/api/auth/login', () =>
        HttpResponse.json({ message: 'Too Many Attempts.' }, { status: 429 }),
      ),
    )
    renderRoute('/login')

    await fillAndSubmit()

    expect(await screen.findByRole('alert')).toHaveTextContent('Too many sign-in attempts')
  })

  it('explains when the API cannot be reached', async () => {
    server.use(http.post('/api/auth/login', () => HttpResponse.error()))
    renderRoute('/login')

    await fillAndSubmit()

    expect(await screen.findByRole('alert')).toHaveTextContent('could not be reached')
  })

  it('disables the submit button while signing in', async () => {
    server.use(
      http.post('/api/auth/login', async () => {
        await delay('infinite')
        return HttpResponse.json({ data: testUser })
      }),
    )
    renderRoute('/login')

    await fillAndSubmit()

    expect(await screen.findByRole('button', { name: 'Signing in…' })).toBeDisabled()
  })

  it('redirects an already signed-in user away from the login page', async () => {
    server.use(http.get('/api/user', () => HttpResponse.json({ data: testUser })))
    const { router } = renderRoute('/login')

    await waitFor(() => {
      expect(router.state.location.pathname).toBe('/')
    })
  })

  it('ignores a return path that would leave the application', async () => {
    server.use(http.get('/api/user', () => HttpResponse.json({ data: testUser })))
    const { router } = renderRoute({
      pathname: '/login',
      state: { from: { pathname: '//evil.example/path', search: '', hash: '' } },
    })

    await waitFor(() => {
      expect(router.state.location.pathname).toBe('/')
    })
  })
})
