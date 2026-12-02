import { useQuery } from '@tanstack/react-query'
import { ApiError, apiRequest } from '../shared/api/client'

/** Mirrors the backend contract of GET /api/health. */
export interface Health {
  status: 'ok' | 'degraded'
  database: 'ok' | 'unavailable'
}

function isHealth(value: unknown): value is Health {
  if (typeof value !== 'object' || value === null) {
    return false
  }
  const candidate = value as Record<string, unknown>
  return (
    (candidate.status === 'ok' || candidate.status === 'degraded') &&
    (candidate.database === 'ok' || candidate.database === 'unavailable')
  )
}

export async function fetchHealth(): Promise<Health> {
  let body: unknown
  try {
    body = await apiRequest('/api/health')
  } catch (error) {
    // 503 is a valid, structured "degraded" health report.
    if (error instanceof ApiError && error.status === 503 && isHealth(error.body)) {
      return error.body
    }
    throw error
  }
  if (!isHealth(body)) {
    throw new ApiError(200, 'Unexpected health response.', body)
  }
  return body
}

export function useHealth() {
  return useQuery({ queryKey: ['health'], queryFn: fetchHealth })
}
