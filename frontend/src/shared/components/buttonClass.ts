export type ButtonVariant = 'primary' | 'secondary' | 'danger'

const variantClasses: Record<ButtonVariant, string> = {
  primary: 'rounded bg-slate-900 px-4 py-2 font-medium text-white disabled:opacity-50',
  secondary: 'rounded border border-slate-300 px-3 py-1 disabled:opacity-50',
  danger: 'rounded bg-red-700 px-3 py-1 text-white disabled:opacity-50',
}

/** Button styling, also for links that act as buttons. */
export function buttonClass(variant: ButtonVariant, className?: string): string {
  return className === undefined
    ? variantClasses[variant]
    : `${variantClasses[variant]} ${className}`
}
