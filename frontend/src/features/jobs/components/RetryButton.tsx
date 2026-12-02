interface RetryButtonProps {
  retryInSeconds: number
  isFetching: boolean
  onRetry: () => void
}

export function RetryButton({ retryInSeconds, isFetching, onRetry }: RetryButtonProps) {
  return (
    <button
      type="button"
      onClick={onRetry}
      disabled={isFetching || retryInSeconds > 0}
      className="mt-2 rounded bg-red-700 px-3 py-1 text-white disabled:opacity-50"
    >
      {retryInSeconds > 0 ? `Retry in ${String(retryInSeconds)} s` : 'Retry'}
    </button>
  )
}
