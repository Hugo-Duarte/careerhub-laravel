/** Fictional API data for component tests; MSW handlers and tests import it from here. */
import type { HealthDto } from '../features/health/api/healthApi'
import type {
  JobApplicationDto,
  JobApplicationsResponseDto,
} from '../features/job-applications/dtos/JobApplicationDto'
import type { AuthenticatedUserDto } from '../features/auth/dtos/AuthenticatedUserDto'
import type {
  JobDetailDto,
  JobSearchResponseDto,
  JobSummaryDto,
} from '../features/jobs/dtos/JobDto'
import type { ProfessionalProfileDto } from '../features/profile/dtos/ProfessionalProfileDto'
import type {
  SavedJobDto,
  SavedJobsResponseDto,
  SavedJobSummaryDto,
} from '../features/saved-jobs/dtos/SavedJobDto'
import type { SuitabilityAssessmentDto } from '../features/suitability/dtos/SuitabilityAssessmentDto'

export const healthyResponse: HealthDto = { status: 'ok', database: 'ok' }

export const testUser: AuthenticatedUserDto = {
  id: 1,
  name: 'Test User',
  email: 'test@example.test',
}

export const noProfileResponse = { message: 'No professional profile has been created yet.' }

export const testProfile: ProfessionalProfileDto = {
  headline: 'Backend engineer',
  current_role: 'Software Engineer',
  summary: 'Summary for automated tests.',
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

export const testJob: JobSummaryDto = {
  id: '1001',
  title: 'Backend Engineer',
  employer_name: 'Example Systems Ltd',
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
  summary: 'Build reliable APIs and services.',
  listing_url: 'https://www.reed.co.uk/jobs/backend-engineer/1001',
  source: 'reed',
}

export const testJobDetail: JobDetailDto = {
  id: '1001',
  title: 'Backend Engineer',
  employer_name: 'Example Systems Ltd',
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
  description: 'Join a small team.\n\n• PHP & Laravel\n• PostgreSQL',
  contract_type: 'permanent',
  working_hours: 'full_time',
  listing_url: 'https://www.reed.co.uk/jobs/backend-engineer/1001',
  external_application_url: 'https://careers.example.test/apply/1001',
  source: 'reed',
  source_name: 'Reed',
}

export function jobSearchResponse(
  jobs: JobSummaryDto[] = [testJob],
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

export const testSavedJob: SavedJobDto = {
  id: 41,
  source: 'reed',
  source_name: 'Reed',
  provider_job_id: '1001',
  title: 'Backend Engineer',
  employer_name: 'Example Systems Ltd',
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
  description: 'Join a small team.\n\n• PHP & Laravel',
  contract_type: 'permanent',
  working_hours: 'full_time',
  listing_url: 'https://www.reed.co.uk/jobs/backend-engineer/1001',
  external_application_url: 'https://careers.example.test/apply/1001',
  is_editable: false,
  captured_at: '2026-12-03T10:15:00Z',
  saved_at: '2026-12-03T10:15:00Z',
}

export const testManualJob: SavedJobDto = {
  id: 42,
  source: 'manual',
  source_name: 'Manual entry',
  provider_job_id: null,
  title: 'Platform Engineer',
  employer_name: 'Fictional Widgets plc',
  location: 'Sampleton',
  salary: {
    minimum: 50000,
    maximum: 60000,
    currency: 'GBP',
    period: 'year',
    annual_minimum: null,
    annual_maximum: null,
  },
  posted_on: null,
  expires_on: '2026-12-20',
  description: 'Run the platform.',
  contract_type: 'contract',
  working_hours: 'part_time',
  listing_url: 'https://jobs.example.test/platform-engineer',
  external_application_url: null,
  is_editable: true,
  captured_at: null,
  saved_at: '2026-12-02T09:00:00Z',
}

export function toSavedJobSummary(job: SavedJobDto): SavedJobSummaryDto {
  return {
    id: job.id,
    source: job.source,
    source_name: job.source_name,
    provider_job_id: job.provider_job_id,
    title: job.title,
    employer_name: job.employer_name,
    location: job.location,
    salary: job.salary,
    expires_on: job.expires_on,
    contract_type: job.contract_type,
    working_hours: job.working_hours,
    saved_at: job.saved_at,
  }
}

export function savedJobsResponse(
  jobs: SavedJobDto[] = [testSavedJob, testManualJob],
  meta: Partial<SavedJobsResponseDto['meta']> = {},
): SavedJobsResponseDto {
  return {
    data: jobs.map(toSavedJobSummary),
    meta: { page: 1, per_page: 25, total: jobs.length, total_pages: 1, ...meta },
  }
}

export const profileRequiredResponse = {
  message: 'Create a professional profile to assess job suitability.',
}

export const testSuitability: SuitabilityAssessmentDto = {
  outcome: 'fail',
  criteria: [
    {
      criterion: 'contract_type',
      outcome: 'fail',
      reason: 'preference_not_matched',
      evidence: { job: 'contract', preferences: ['permanent'] },
      explanation:
        "Your preferences (permanent) do not include the job's contract type (contract).",
    },
    {
      criterion: 'salary',
      outcome: 'pass',
      reason: 'salary_meets_minimum',
      evidence: {
        annual_minimum: 50000,
        annual_maximum: 60000,
        currency: 'GBP',
        period: 'year',
        expected_minimum: 50000,
      },
      explanation: 'The advertised annual maximum of £60,000 meets your minimum of £50,000.',
    },
    {
      criterion: 'target_role',
      outcome: 'unknown',
      reason: 'no_phrase_matched',
      evidence: { job: 'Platform Engineer', preferences: ['Data Scientist'], matched: null },
      explanation:
        'The job\'s title does not contain any of "Data Scientist", so a match is not confirmed.',
    },
  ],
}

export const noApplicationResponse = { message: 'No application is being tracked for this job.' }

export const applicationChangedResponse = {
  message: 'This application changed since you opened it. Reload to see the latest version.',
}

/** The application tracked for testManualJob. */
export const testApplication: JobApplicationDto = {
  id: 7,
  saved_job_id: 42,
  status: 'interviewing',
  applied_on: '2026-12-01',
  follow_up_on: '2026-12-15',
  notes: 'First interview booked.',
  version: 2,
  created_at: '2026-12-01T09:00:00Z',
  updated_at: '2026-12-05T14:30:00Z',
}

export function jobApplicationsResponse(
  applications: JobApplicationDto[] = [testApplication],
  meta: Partial<JobApplicationsResponseDto['meta']> = {},
): JobApplicationsResponseDto {
  const jobs = [testSavedJob, testManualJob]
  return {
    data: applications.map((application) => {
      const job =
        jobs.find((candidate) => candidate.id === application.saved_job_id) ?? testManualJob
      return {
        ...application,
        job: {
          id: job.id,
          title: job.title,
          employer_name: job.employer_name,
          location: job.location,
          source_name: job.source_name,
        },
      }
    }),
    meta: { page: 1, per_page: 25, total: applications.length, total_pages: 1, ...meta },
  }
}
