import { http, HttpResponse } from 'msw'
import type { Health } from '../api/health'
import type { AuthenticatedUserDto } from '../features/auth/dtos/AuthenticatedUserDto'

export const healthyResponse: Health = { status: 'ok', database: 'ok' }

export const demoUser: AuthenticatedUserDto = {
  id: 1,
  name: 'Demo User',
  email: 'demo@example.test',
}

export const invalidCredentialsResponse = {
  message: 'These credentials do not match our records.',
  errors: { email: ['These credentials do not match our records.'] },
}

/** Default: API healthy, nobody signed in. Tests override with server.use(...). */
export const handlers = [
  http.get('/api/health', () => HttpResponse.json(healthyResponse)),
  http.get('/sanctum/csrf-cookie', () => new HttpResponse(null, { status: 204 })),
  http.get('/api/user', () => HttpResponse.json({ message: 'Unauthenticated.' }, { status: 401 })),
  http.post('/api/auth/login', () =>
    HttpResponse.json(invalidCredentialsResponse, { status: 422 }),
  ),
  http.post('/api/auth/logout', () => new HttpResponse(null, { status: 204 })),
]

/** Handlers for an existing authenticated session. */
export function signedInHandlers(user: AuthenticatedUserDto = demoUser) {
  return [http.get('/api/user', () => HttpResponse.json({ data: user }))]
}
