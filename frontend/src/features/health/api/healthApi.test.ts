import { http, HttpResponse } from 'msw'
import { describe, expect, it } from 'vitest'
import { healthyResponse } from '../../../mocks/fixtures'
import { server } from '../../../mocks/server'
import { InvalidResponseError } from '../../../shared/api/client'
import { getHealth } from './healthApi'

describe('getHealth', () => {
  it('returns the health report', async () => {
    await expect(getHealth()).resolves.toEqual(healthyResponse)
  })

  it('returns a degraded report from a structured 503 response', async () => {
    const degraded = { status: 'degraded', database: 'unavailable' }
    server.use(http.get('/api/health', () => HttpResponse.json(degraded, { status: 503 })))

    await expect(getHealth()).resolves.toEqual(degraded)
  })

  it('rejects a 503 response without a health report', async () => {
    server.use(
      http.get('/api/health', () => HttpResponse.json({ message: 'Down' }, { status: 503 })),
    )

    await expect(getHealth()).rejects.toMatchObject({ status: 503 })
  })

  it('rejects a success response that does not match the health contract', async () => {
    server.use(http.get('/api/health', () => HttpResponse.json({ status: 'maybe' })))

    await expect(getHealth()).rejects.toBeInstanceOf(InvalidResponseError)
  })
})
