import { screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { signedInHandlers } from '../mocks/handlers'
import { server } from '../mocks/server'
import { renderRoute } from '../test/render'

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

  it('renders a public not-found page for unknown paths', () => {
    renderRoute('/no-such-page')

    expect(screen.getByRole('heading', { name: 'Page not found' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Back to home' })).toHaveAttribute('href', '/')
  })
})
