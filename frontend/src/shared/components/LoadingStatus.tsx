import type { ReactNode } from 'react'

export function LoadingStatus({
  children,
  className,
}: {
  children: ReactNode
  className?: string
}) {
  return (
    <p
      role="status"
      className={className === undefined ? 'text-slate-500' : `text-slate-500 ${className}`}
    >
      {children}
    </p>
  )
}
