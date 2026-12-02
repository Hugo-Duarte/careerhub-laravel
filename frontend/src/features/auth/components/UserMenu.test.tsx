import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { describe, expect, it } from 'vitest'
import { testUser } from '../../../mocks/fixtures'
import { server } from '../../../mocks/server'
import { renderRoute } from '../../../test/render'
import { currentUserQueryKey } from '../../../shared/session/sessionCache'

describe('UserMenu sign-out', () => {
  it('signs out, clears cached session data and returns to the login page', async () => {
    const user = userEvent.setup()
    let signedIn = true
    let logoutCalls = 0
    server.use(
      http.get('/api/user', () =>
        signedIn
          ? HttpResponse.json({ data: testUser })
          : HttpResponse.json({ message: 'Unauthenticated.' }, { status: 401 }),
      ),
      http.post('/api/auth/logout', () => {
        logoutCalls += 1
        signedIn = false
        return new HttpResponse(null, { status: 204 })
      }),
    )
    const { router, queryClient } = renderRoute('/')
    const draftMutationKey = ['profile', 'update']
    queryClient.getMutationCache().build(queryClient, { mutationKey: draftMutationKey })

    await user.click(await screen.findByRole('button', { name: 'Sign out' }))

    expect(await screen.findByRole('heading', { name: 'Sign in to CareerHub' })).toBeInTheDocument()
    expect(router.state.location.pathname).toBe('/login')
    expect(logoutCalls).toBe(1)
    expect(queryClient.getQueryData(currentUserQueryKey)).toBeNull()
    expect(queryClient.getQueryData(['health'])).toBeUndefined()
    expect(queryClient.getMutationCache().find({ mutationKey: draftMutationKey })).toBeUndefined()
  })

  it('stays signed in and reports an error when sign-out fails', async () => {
    const user = userEvent.setup()
    server.use(
      http.get('/api/user', () => HttpResponse.json({ data: testUser })),
      http.post('/api/auth/logout', () =>
        HttpResponse.json({ message: 'Server Error' }, { status: 500 }),
      ),
    )
    const { router } = renderRoute('/')

    await user.click(await screen.findByRole('button', { name: 'Sign out' }))

    expect(await screen.findByText('Sign-out failed. Please try again.')).toBeInTheDocument()
    await waitFor(() => {
      expect(router.state.location.pathname).toBe('/')
    })
  })
})
