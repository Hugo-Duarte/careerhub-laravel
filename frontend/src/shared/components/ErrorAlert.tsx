import type { ReactNode } from 'react'
import { Button } from './Button'

interface ErrorAlertProps {
  children: ReactNode
  /** Shows a Retry button when given. */
  onRetry?: () => void
  isRetrying?: boolean
  /** Disables the Retry button while the server's Retry-After period runs. */
  retryInSeconds?: number
  className?: string
}

export function ErrorAlert({
  children,
  onRetry,
  isRetrying = false,
  retryInSeconds = 0,
  className,
}: ErrorAlertProps) {
  const alertClass = 'rounded border border-red-300 bg-red-50 p-4 text-red-800'
  return (
    <div
      role="alert"
      className={className === undefined ? alertClass : `${alertClass} ${className}`}
    >
      <p>{children}</p>
      {onRetry && (
        <Button
          variant="danger"
          className="mt-2"
          onClick={onRetry}
          disabled={isRetrying || retryInSeconds > 0}
        >
          {retryInSeconds > 0 ? `Retry in ${String(retryInSeconds)} s` : 'Retry'}
        </Button>
      )}
    </div>
  )
}
