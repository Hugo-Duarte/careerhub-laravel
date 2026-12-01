import { screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { renderRoute } from '../test/render'

describe('routes', () => {
  it('renders the home page with the API health panel', async () => {
    renderRoute('/')

    expect(screen.getByRole('heading', { name: 'CareerHub' })).toBeInTheDocument()
    expect(await screen.findByRole('status', { name: 'API health' })).toBeInTheDocument()
  })

  it('renders a not-found page for unknown paths', () => {
    renderRoute('/no-such-page')

    expect(screen.getByRole('heading', { name: 'Page not found' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Back to home' })).toHaveAttribute('href', '/')
  })
})
