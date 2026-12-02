/** Mirrors the backend contract of GET /api/health. */
export interface HealthDto {
  status: 'ok' | 'degraded'
  database: 'ok' | 'unavailable'
}
