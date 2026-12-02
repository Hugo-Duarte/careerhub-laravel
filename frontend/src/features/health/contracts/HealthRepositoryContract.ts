import type { HealthDto } from '../dtos/HealthDto'

export interface HealthRepositoryContract {
  /** Resolves with a degraded report on 503; rejects with an ApiError for other failures. */
  getHealth(): Promise<HealthDto>
}
