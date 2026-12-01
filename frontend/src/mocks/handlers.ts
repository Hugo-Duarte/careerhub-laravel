import { http, HttpResponse } from 'msw'
import type { Health } from '../api/health'

export const healthyResponse: Health = { status: 'ok', database: 'ok' }

export const handlers = [http.get('/api/health', () => HttpResponse.json(healthyResponse))]
