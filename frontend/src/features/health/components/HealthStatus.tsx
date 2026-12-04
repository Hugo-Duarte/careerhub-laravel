import { ErrorAlert } from '../../../shared/components/ErrorAlert'
import { LoadingStatus } from '../../../shared/components/LoadingStatus'
import { useHealth } from '../hooks/useHealth'

export function HealthStatus() {
  const { data, isPending, isError, refetch, isFetching } = useHealth()

  if (isPending) {
    return <LoadingStatus>Checking API status…</LoadingStatus>
  }

  if (isError) {
    return (
      <ErrorAlert onRetry={() => void refetch()} isRetrying={isFetching}>
        The CareerHub API could not be reached.
      </ErrorAlert>
    )
  }

  const isHealthy = data.status === 'ok'

  return (
    <dl
      role="status"
      aria-label="API health"
      className={`grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 rounded border p-4 ${
        isHealthy ? 'border-green-300 bg-green-50' : 'border-amber-300 bg-amber-50'
      }`}
    >
      <dt className="font-medium">API</dt>
      <dd>{isHealthy ? 'ok' : 'degraded'}</dd>
      <dt className="font-medium">Database</dt>
      <dd>{data.database}</dd>
    </dl>
  )
}
