import { http, HttpResponse } from 'msw'
import type { HealthDto } from '../features/health/dtos/HealthDto'
import type { AuthenticatedUserDto } from '../features/auth/dtos/AuthenticatedUserDto'
import type {
  JobDetailDto,
  JobSearchResponseDto,
  JobSummaryDto,
} from '../features/jobs/dtos/JobDto'
import type { ProfessionalProfileDto } from '../features/profile/dtos/ProfessionalProfileDto'

export const healthyResponse: HealthDto = { status: 'ok', database: 'ok' }

export const demoUser: AuthenticatedUserDto = {
  id: 1,
  name: 'Demo User',
  email: 'demo@example.test',
}

export const noProfileResponse = { message: 'No professional profile has been created yet.' }

export const demoProfile: ProfessionalProfileDto = {
  headline: 'Backend engineer',
  current_role: 'Software Engineer',
  summary: 'Synthetic summary.',
  skills: [
    { name: 'PHP', category: 'programming_language', years_of_experience: 5 },
    { name: 'Laravel', category: 'framework', years_of_experience: null },
  ],
  employments: [
    {
      employer: 'Example Ltd',
      job_title: 'Developer',
      location: 'Leeds',
      start_month: '2020-01',
      end_month: null,
      responsibilities: ['Build APIs'],
      achievements: ['Shipped the billing service'],
    },
  ],
  preferences: {
    target_roles: ['Senior Engineer'],
    preferred_locations: ['Leeds'],
    contract_types: ['permanent'],
    working_hours: ['full_time'],
    working_arrangements: ['remote', 'hybrid'],
    salary_min_annual: 50000,
    salary_max_annual: 65000,
  },
}

export const invalidCredentialsResponse = {
  message: 'These credentials do not match our records.',
  errors: { email: ['These credentials do not match our records.'] },
}

export const demoJob: JobSummaryDto = {
  id: '1001',
  title: 'Synthetic Backend Engineer',
  employer_name: 'Synthetic Systems Ltd',
  location: 'Testford',
  salary: {
    minimum: 45000,
    maximum: 55000,
    currency: 'GBP',
    period: null,
    annual_minimum: null,
    annual_maximum: null,
  },
  posted_on: '2026-12-01',
  expires_on: '2026-12-31',
  summary: 'Build synthetic APIs and services.',
  listing_url: 'https://www.reed.co.uk/jobs/synthetic-backend-engineer/1001',
}

export const demoJobDetail: JobDetailDto = {
  id: '1001',
  title: 'Synthetic Backend Engineer',
  employer_name: 'Synthetic Systems Ltd',
  location: 'Testford',
  salary: {
    minimum: 45000,
    maximum: 55000,
    currency: 'GBP',
    period: 'year',
    annual_minimum: 45000,
    annual_maximum: 55000,
  },
  posted_on: '2026-12-01',
  expires_on: '2026-12-31',
  description: 'Join a synthetic team.\n\n• PHP & Laravel\n• PostgreSQL',
  contract_type: 'permanent',
  working_hours: 'full_time',
  listing_url: 'https://www.reed.co.uk/jobs/synthetic-backend-engineer/1001',
  external_application_url: 'https://careers.example.test/apply/1001',
  source_name: 'Reed',
}

export function jobSearchResponse(
  jobs: JobSummaryDto[] = [demoJob],
  meta: Partial<JobSearchResponseDto['meta']> = {},
): JobSearchResponseDto {
  return {
    data: jobs,
    meta: {
      page: 1,
      per_page: 25,
      total: jobs.length,
      total_pages: jobs.length === 0 ? 0 : 1,
      ...meta,
    },
  }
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
  http.get('/api/profile', () => HttpResponse.json(noProfileResponse, { status: 404 })),
  http.get('/api/jobs', () => HttpResponse.json(jobSearchResponse())),
  http.get('/api/jobs/:jobId', ({ params }) =>
    params.jobId === demoJobDetail.id
      ? HttpResponse.json({ data: demoJobDetail })
      : HttpResponse.json({ message: 'This job is no longer available.' }, { status: 404 }),
  ),
]

/** Handlers for an existing authenticated session. */
export function signedInHandlers(user: AuthenticatedUserDto = demoUser) {
  return [http.get('/api/user', () => HttpResponse.json({ data: user }))]
}
