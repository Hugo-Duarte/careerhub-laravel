import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { ErrorAlert } from './ErrorAlert'

describe('ErrorAlert', () => {
  it('shows the message without a Retry button when retrying is not offered', () => {
    render(<ErrorAlert>Jobs could not be loaded.</ErrorAlert>)

    expect(screen.getByRole('alert')).toHaveTextContent('Jobs could not be loaded.')
    expect(screen.queryByRole('button')).not.toBeInTheDocument()
  })

  it('retries when the Retry button is pressed', async () => {
    const onRetry = vi.fn()
    render(<ErrorAlert onRetry={onRetry}>The API could not be reached.</ErrorAlert>)

    await userEvent.setup().click(screen.getByRole('button', { name: 'Retry' }))

    expect(onRetry).toHaveBeenCalledOnce()
  })

  it('disables retrying while a retry is running or the server asks to wait', () => {
    const { rerender } = render(
      <ErrorAlert onRetry={vi.fn()} isRetrying>
        Failed.
      </ErrorAlert>,
    )
    expect(screen.getByRole('button', { name: 'Retry' })).toBeDisabled()

    rerender(
      <ErrorAlert onRetry={vi.fn()} retryInSeconds={12}>
        Failed.
      </ErrorAlert>,
    )
    expect(screen.getByRole('button', { name: 'Retry in 12 s' })).toBeDisabled()
  })
})
