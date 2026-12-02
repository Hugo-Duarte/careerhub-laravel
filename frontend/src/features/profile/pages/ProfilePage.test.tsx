import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { delay, http, HttpResponse } from 'msw'
import { beforeEach, describe, expect, it } from 'vitest'
import { createQueryClient } from '../../../app/queryClient'
import { demoProfile, demoUser, signedInHandlers } from '../../../mocks/handlers'
import { server } from '../../../mocks/server'
import { renderRoute } from '../../../test/render'
import { profileQueryKey } from '../hooks/useProfile'

describe('ProfilePage', () => {
  beforeEach(() => {
    server.use(...signedInHandlers())
  })

  it('shows a loading state while the profile is fetched', async () => {
    server.use(
      http.get('/api/profile', async () => {
        await delay('infinite')
        return HttpResponse.json({ data: demoProfile })
      }),
    )
    renderRoute('/profile')

    expect(await screen.findByText('Loading your profile…')).toBeInTheDocument()
  })

  it('invites the user to create a profile when none exists', async () => {
    renderRoute('/profile')

    expect(
      await screen.findByText('You have not created a professional profile yet.'),
    ).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Create your profile' })).toHaveAttribute(
      'href',
      '/profile/edit',
    )
  })

  it('shows the profile grouped into sections', async () => {
    server.use(http.get('/api/profile', () => HttpResponse.json({ data: demoProfile })))
    renderRoute('/profile')

    expect(await screen.findByText('Backend engineer')).toBeInTheDocument()
    const skills = screen.getByRole('region', { name: 'Skills' })
    expect(within(skills).getByText('Programming language')).toBeInTheDocument()
    expect(within(skills).getByText('PHP (5 yrs)')).toBeInTheDocument()
    expect(within(skills).getByText('Laravel')).toBeInTheDocument()
    const employment = screen.getByRole('region', { name: 'Employment history' })
    expect(within(employment).getByText('Developer, Example Ltd')).toBeInTheDocument()
    expect(within(employment).getByText(/2020-01 – present/)).toBeInTheDocument()
    const preferences = screen.getByRole('region', { name: 'Job preferences' })
    expect(within(preferences).getByText('Remote, Hybrid')).toBeInTheDocument()
    expect(within(preferences).getByText('£50,000 – £65,000')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Edit profile' })).toBeInTheDocument()
  })

  it('removes the cached profile when the user signs out', async () => {
    let signedIn = true
    server.use(
      http.get('/api/user', () =>
        signedIn
          ? HttpResponse.json({ data: demoUser })
          : HttpResponse.json({ message: 'Unauthenticated.' }, { status: 401 }),
      ),
      http.post('/api/auth/logout', () => {
        signedIn = false
        return new HttpResponse(null, { status: 204 })
      }),
      http.get('/api/profile', () => HttpResponse.json({ data: demoProfile })),
    )
    const { queryClient } = renderRoute('/profile')
    await screen.findByText('Backend engineer')
    expect(queryClient.getQueryData(profileQueryKey)).toEqual(demoProfile)

    await userEvent.click(screen.getByRole('button', { name: 'Sign out' }))

    expect(await screen.findByRole('heading', { name: 'Sign in to CareerHub' })).toBeInTheDocument()
    expect(queryClient.getQueryData(profileQueryKey)).toBeUndefined()
  })

  it('shows an error with retry when the profile cannot be loaded', async () => {
    server.use(
      http.get('/api/profile', () => HttpResponse.json({}, { status: 500 }), { once: true }),
      http.get('/api/profile', () => HttpResponse.json({ data: demoProfile })),
    )
    const queryClient = createQueryClient()
    queryClient.setDefaultOptions({ queries: { retry: false } })
    renderRoute('/profile', { queryClient })

    expect(await screen.findByRole('alert')).toHaveTextContent('could not be loaded')
    await userEvent.click(screen.getByRole('button', { name: 'Retry' }))

    expect(await screen.findByText('Backend engineer')).toBeInTheDocument()
  })
})
