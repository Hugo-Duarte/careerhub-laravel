import { useHealth } from '../hooks/useHealth'

export function HealthStatus() {
  const { data, isPending, isError, refetch, isFetching } = useHealth()

  if (isPending) {
    return (
      <p role="status" className="text-slate-500">
        Checking API status…
      </p>
    )
  }

  if (isError) {
    return (
      <div role="alert" className="rounded border border-red-300 bg-red-50 p-4 text-red-800">
        <p>The CareerHub API could not be reached.</p>
        <button
          type="button"
          onClick={() => void refetch()}
          disabled={isFetching}
          className="mt-2 rounded bg-red-700 px-3 py-1 text-white disabled:opacity-50"
        >
          Retry
        </button>
      </div>
    )
  }

  const healthy = data.status === 'ok'

  return (
    <dl
      role="status"
      aria-label="API health"
      className={`grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 rounded border p-4 ${
        healthy ? 'border-green-300 bg-green-50' : 'border-amber-300 bg-amber-50'
      }`}
    >
      <dt className="font-medium">API</dt>
      <dd>{healthy ? 'ok' : 'degraded'}</dd>
      <dt className="font-medium">Database</dt>
      <dd>{data.database}</dd>
    </dl>
  )
}
