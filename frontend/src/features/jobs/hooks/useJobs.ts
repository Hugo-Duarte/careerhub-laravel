import { keepPreviousData, queryOptions, skipToken, useQuery } from '@tanstack/react-query'
import { ApiError, MAXIMUM_RETRY_AFTER_SECONDS } from '../../../shared/api/client'
import type { JobRepositoryContract } from '../contracts/JobRepositoryContract'
import type { JobSearchRequestDto } from '../dtos/JobDto'
import { useJobRepository } from './jobRepositoryContext'

export const jobsQueryKey = ['jobs'] as const

/**
 * How long a job response counts as fresh (staleTime): a cached response is reused without a new
 * provider request. How long an unused response stays cached is React Query's gcTime (default five minutes).
 */
export const JOB_CACHE_STALE_TIME_MS = 5 * 60 * 1000

/**
 * To spare the shared provider quota, a job request is retried only once, and
 * only when the provider is unavailable and says when to try again; the query
 * client's retry delay then waits for that Retry-After period.
 */
export function shouldRetryJobRequest(failureCount: number, error: unknown): boolean {
  return (
    failureCount < 1 &&
    error instanceof ApiError &&
    error.status === 503 &&
    error.retryAfterSeconds !== null &&
    error.retryAfterSeconds <= MAXIMUM_RETRY_AFTER_SECONDS
  )
}

function jobSearchQuery(repository: JobRepositoryContract, request: JobSearchRequestDto | null) {
  return queryOptions({
    queryKey: [...jobsQueryKey, 'search', request],
    queryFn: request === null ? skipToken : () => repository.searchJobs(request),
    placeholderData: keepPreviousData,
    retry: shouldRetryJobRequest,
    staleTime: JOB_CACHE_STALE_TIME_MS,
  })
}

function jobDetailQuery(repository: JobRepositoryContract, jobId: string) {
  return queryOptions({
    queryKey: [...jobsQueryKey, 'detail', jobId],
    queryFn: () => repository.getJob(jobId),
    retry: shouldRetryJobRequest,
    staleTime: JOB_CACHE_STALE_TIME_MS,
  })
}

/** Results live only in this session's in-memory query cache, which is cleared on logout. */
export function useJobSearch(request: JobSearchRequestDto | null) {
  const repository = useJobRepository()
  return useQuery(jobSearchQuery(repository, request))
}

export function useJob(jobId: string) {
  const repository = useJobRepository()
  return useQuery(jobDetailQuery(repository, jobId))
}
