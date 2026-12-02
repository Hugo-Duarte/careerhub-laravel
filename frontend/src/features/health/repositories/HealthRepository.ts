import { ApiError, apiRequest } from '../../../shared/api/client'
import type { HealthRepositoryContract } from '../contracts/HealthRepositoryContract'
import type { HealthDto } from '../dtos/HealthDto'

function isHealth(value: unknown): value is HealthDto {
  if (typeof value !== 'object' || value === null) {
    return false
  }
  const candidate = value as Record<string, unknown>
  return (
    (candidate.status === 'ok' || candidate.status === 'degraded') &&
    (candidate.database === 'ok' || candidate.database === 'unavailable')
  )
}

export class HealthRepository implements HealthRepositoryContract {
  async getHealth(): Promise<HealthDto> {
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
}
