const buttonClass = 'rounded border border-slate-300 px-3 py-1 disabled:opacity-50'

interface PaginationProps {
  page: number
  totalPages: number
  disabled: boolean
  onPageChange: (page: number) => void
}

export function Pagination({ page, totalPages, disabled, onPageChange }: PaginationProps) {
  if (totalPages <= 1) {
    return null
  }

  return (
    <nav aria-label="Pagination" className="flex items-center gap-4">
      <button
        type="button"
        className={buttonClass}
        disabled={disabled || page <= 1}
        onClick={() => {
          onPageChange(page - 1)
        }}
      >
        Previous page
      </button>
      <p>
        Page {page} of {totalPages}
      </p>
      <button
        type="button"
        className={buttonClass}
        disabled={disabled || page >= totalPages}
        onClick={() => {
          onPageChange(page + 1)
        }}
      >
        Next page
      </button>
    </nav>
  )
}
