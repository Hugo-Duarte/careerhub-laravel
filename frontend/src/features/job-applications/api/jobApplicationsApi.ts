import { ApiError, apiRequest, InvalidResponseError } from '../../../shared/api/client'
import type {
  ApplicationStatus,
  JobApplicationDto,
  JobApplicationRequestDto,
  JobApplicationsResponseDto,
  JobApplicationUpdateDto,
} from '../dtos/JobApplicationDto'
import { isJobApplicationResponse, isJobApplicationsResponse } from './isJobApplicationResponse'

function toApplication(body: unknown): JobApplicationDto {
  if (!isJobApplicationResponse(body)) {
    throw new InvalidResponseError('Unexpected job application response.', body)
  }
  return body.data
}

function applicationPath(savedJobId: string): string {
  return `/api/saved-jobs/${encodeURIComponent(savedJobId)}/application`
}

export async function listJobApplications(
  page: number,
  status: ApplicationStatus | null,
): Promise<JobApplicationsResponseDto> {
  const query = new URLSearchParams({ page: String(page) })
  if (status !== null) {
    query.set('status', status)
  }
  const body = await apiRequest(`/api/job-applications?${query.toString()}`)
  if (!isJobApplicationsResponse(body)) {
    throw new InvalidResponseError('Unexpected job applications response.', body)
  }
  return body
}

/** Returns null when no application is tracked for the job, or the job is not the user's. */
export async function getJobApplication(savedJobId: string): Promise<JobApplicationDto | null> {
  let body: unknown
  try {
    body = await apiRequest(applicationPath(savedJobId))
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) {
      return null
    }
    throw error
  }
  return toApplication(body)
}

/** Rejects with an ApiError: 404 for a missing job, 409 if already tracked, 422 for invalid fields. */
export async function trackJobApplication(
  savedJobId: string,
  request: JobApplicationRequestDto,
): Promise<JobApplicationDto> {
  const body = await apiRequest(applicationPath(savedJobId), {
    method: 'POST',
    body: JSON.stringify(request),
  })
  return toApplication(body)
}

/** Rejects with an ApiError: 404 if missing, 409 if it was replaced or changed since it was read, 422 for invalid fields. */
export async function updateJobApplication(
  savedJobId: string,
  request: JobApplicationUpdateDto,
): Promise<JobApplicationDto> {
  const body = await apiRequest(applicationPath(savedJobId), {
    method: 'PUT',
    body: JSON.stringify(request),
  })
  return toApplication(body)
}

/** Rejects with an ApiError: 404 if missing. */
export async function deleteJobApplication(savedJobId: string): Promise<void> {
  await apiRequest(applicationPath(savedJobId), { method: 'DELETE' })
}
