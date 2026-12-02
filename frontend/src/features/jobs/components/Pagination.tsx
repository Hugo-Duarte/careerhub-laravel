import { Button } from '../../../shared/components/Button'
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
      <Button
        disabled={disabled || page <= 1}
        onClick={() => {
          onPageChange(page - 1)
        }}
      >
        Previous page
      </Button>
      <p>
        Page {page} of {totalPages}
      </p>
      <Button
        disabled={disabled || page >= totalPages}
        onClick={() => {
          onPageChange(page + 1)
        }}
      >
        Next page
      </Button>
    </nav>
  )
}
