import type { JobDetailDto, JobSearchRequestDto, JobSearchResponseDto } from '../dtos/JobDto'

export interface JobRepositoryContract {
  /** Rejects with an ApiError: 422 for invalid criteria, 429, 502 or 503 when search is unavailable. */
  searchJobs(request: JobSearchRequestDto): Promise<JobSearchResponseDto>

  /** Returns null when the job does not exist or is no longer available. */
  getJob(jobId: string): Promise<JobDetailDto | null>
}
