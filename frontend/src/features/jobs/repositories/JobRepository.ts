import { ApiError, apiRequest, InvalidResponseError } from '../../../shared/api/client'
import type { JobRepositoryContract } from '../contracts/JobRepositoryContract'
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

export class JobRepository implements JobRepositoryContract {
  async searchJobs(request: JobSearchRequestDto): Promise<JobSearchResponseDto> {
    const body = await apiRequest(`/api/jobs?${toQueryString(request)}`)
    if (!isJobSearchResponse(body)) {
      throw new InvalidResponseError('Unexpected job search response.', body)
    }
    return body
  }

  async getJob(jobId: string): Promise<JobDetailDto | null> {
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
}
