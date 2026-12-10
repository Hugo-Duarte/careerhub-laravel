import { screen, waitFor, within } from '@testing-library/react'
import { describe, expect, it, vi } from 'vitest'
import { signedInHandlers } from '../mocks/handlers'
import { server } from '../mocks/server'
import { renderRoute } from '../test/render'
import { routes } from './router'

function Broken(): never {
  throw new Error('Render failure')
}

describe('routes', () => {
  it('renders the protected home page with the API health panel for a signed-in user', async () => {
    server.use(...signedInHandlers())
    renderRoute('/')

    expect(await screen.findByRole('heading', { name: 'CareerHub' })).toBeInTheDocument()
    expect(await screen.findByRole('status', { name: 'API health' })).toBeInTheDocument()
  })

  it('redirects guests from the home page to the login page', async () => {
    renderRoute('/')

    expect(await screen.findByRole('heading', { name: 'Sign in to CareerHub' })).toBeInTheDocument()
  })

  it('renders a public not-found page for unknown paths', async () => {
    renderRoute('/no-such-page')

    expect(screen.getByRole('heading', { name: 'Page not found' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Back to home' })).toHaveAttribute('href', '/')
    await waitFor(() => {
      expect(document.title).toBe('Page not found · CareerHub')
    })
  })

  it.each([
    ['/', 'Home · CareerHub'],
    ['/jobs', 'Find jobs · CareerHub'],
    ['/applications', 'Applications · CareerHub'],
  ])('names the page at %s in the document title', async (path, title) => {
    server.use(...signedInHandlers())
    renderRoute(path)

    await waitFor(() => {
      expect(document.title).toBe(title)
    })
  })

  it('marks the current section in the main navigation', async () => {
    server.use(...signedInHandlers())
    renderRoute('/profile')

    const navigation = await screen.findByRole('navigation', { name: 'Main' })
    expect(within(navigation).getByRole('link', { name: 'Profile' })).toHaveAttribute(
      'aria-current',
      'page',
    )
    expect(within(navigation).getByRole('link', { name: 'Jobs' })).not.toHaveAttribute(
      'aria-current',
    )
  })

  it('shows a recoverable error page when a page fails to render', () => {
    vi.spyOn(console, 'error').mockImplementation(() => undefined)
    const [root] = routes
    renderRoute('/broken', {
      routes: [
        { errorElement: root.errorElement, children: [{ path: '/broken', element: <Broken /> }] },
      ],
    })

    expect(screen.getByRole('heading', { name: 'Something went wrong' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Back to home' })).toHaveAttribute('href', '/')
    expect(screen.queryByText('Render failure')).not.toBeInTheDocument()
  })
})
