import { ApiError, apiRequest, InvalidResponseError } from '../../../shared/api/client'
import type { JobDetailDto, JobSearchRequestDto, JobSearchResponseDto } from '../dtos/JobDto'
import { isJobDetailResponse, isJobSearchResponse } from './isJobResponse'

export function toQueryString(request: JobSearchRequestDto): string {
  const params = new URLSearchParams()
  const scalars = [
    ['keywords', request.keywords],
    ['location', request.location],
    ['distance_miles', request.distance_miles],
    ['salary_min', request.salary_min],
    ['salary_max', request.salary_max],
    ['page', request.page],
  ] as const
  for (const [name, value] of scalars) {
    if (value !== undefined) {
      params.append(name, String(value))
    }
  }
  for (const type of request.contract_types ?? []) {
    params.append('contract_types[]', type)
  }
  for (const hours of request.working_hours ?? []) {
    params.append('working_hours[]', hours)
  }
  return params.toString()
}

/** Rejects with an ApiError: 422 for invalid criteria, 429, 502 or 503 when search is unavailable. */
export async function searchJobs(request: JobSearchRequestDto): Promise<JobSearchResponseDto> {
  const body = await apiRequest(`/api/jobs?${toQueryString(request)}`)
  if (!isJobSearchResponse(body)) {
    throw new InvalidResponseError('Unexpected job search response.', body)
  }
  return body
}

/** Returns null when the job does not exist or is no longer available. */
export async function getJob(jobId: string): Promise<JobDetailDto | null> {
  let body: unknown
  try {
    body = await apiRequest(`/api/jobs/${encodeURIComponent(jobId)}`)
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) {
      return null
    }
    throw error
  }
  if (!isJobDetailResponse(body)) {
    throw new InvalidResponseError('Unexpected job response.', body)
  }
  return body.data
}
