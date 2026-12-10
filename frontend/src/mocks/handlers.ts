import { http, HttpResponse } from 'msw'
import type { AuthenticatedUserDto } from '../features/auth/dtos/AuthenticatedUserDto'
import {
  healthyResponse,
  invalidCredentialsResponse,
  jobSearchResponse,
  jobApplicationsResponse,
  noApplicationResponse,
  noProfileResponse,
  profileRequiredResponse,
  savedJobsResponse,
  testJobDetail,
  testUser,
} from './fixtures'

/** Default: API healthy, nobody signed in. Tests override with server.use(...). */
export const handlers = [
  http.get('/api/health', () => HttpResponse.json(healthyResponse)),
  http.get('/sanctum/csrf-cookie', () => new HttpResponse(null, { status: 204 })),
  http.get('/api/user', () => HttpResponse.json({ message: 'Unauthenticated.' }, { status: 401 })),
  http.post('/api/auth/login', () =>
    HttpResponse.json(invalidCredentialsResponse, { status: 422 }),
  ),
  http.post('/api/auth/logout', () => new HttpResponse(null, { status: 204 })),
  http.get('/api/profile', () => HttpResponse.json(noProfileResponse, { status: 404 })),
  http.get('/api/saved-jobs', () => HttpResponse.json(savedJobsResponse([]))),
  http.get('/api/saved-jobs/:savedJobId/application', () =>
    HttpResponse.json(noApplicationResponse, { status: 404 }),
  ),
  http.get('/api/job-applications', () => HttpResponse.json(jobApplicationsResponse([]))),
  http.get('/api/saved-jobs/:savedJobId/suitability', () =>
    HttpResponse.json(profileRequiredResponse, { status: 409 }),
  ),
  http.get('/api/jobs', () => HttpResponse.json(jobSearchResponse())),
  http.get('/api/jobs/:jobId', ({ params }) =>
    params.jobId === testJobDetail.id
      ? HttpResponse.json({ data: testJobDetail })
      : HttpResponse.json({ message: 'This job is no longer available.' }, { status: 404 }),
  ),
]

/** Handlers for an existing authenticated session. */
export function signedInHandlers(user: AuthenticatedUserDto = testUser) {
  return [http.get('/api/user', () => HttpResponse.json({ data: user }))]
}
