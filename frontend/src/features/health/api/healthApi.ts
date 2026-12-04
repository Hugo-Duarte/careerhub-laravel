import { ApiError, apiRequest, InvalidResponseError } from '../../../shared/api/client'
import { isRecord, oneOf } from '../../../shared/api/typeGuards'

/** Mirrors the backend contract of GET /api/health. */
export interface HealthDto {
  status: 'ok' | 'degraded'
  database: 'ok' | 'unavailable'
}

function isHealth(value: unknown): value is HealthDto {
  return (
    isRecord(value) &&
    oneOf(['ok', 'degraded'])(value.status) &&
    oneOf(['ok', 'unavailable'])(value.database)
  )
}

/** Resolves with a degraded report on 503; rejects with an ApiError for other failures. */
export async function getHealth(): Promise<HealthDto> {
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
    throw new InvalidResponseError('Unexpected health response.', body)
  }
  return body
}
