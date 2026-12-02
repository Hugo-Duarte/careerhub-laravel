import { keepPreviousData, skipToken, useQuery } from '@tanstack/react-query'
import type { JobSearchRequestDto } from '../dtos/JobDto'
import { useJobRepository } from './jobRepositoryContext'

export const jobsQueryKey = ['jobs'] as const

/**
 * Results live only in this session's in-memory query cache, which is cleared
 * on logout. Requests are not retried, to spare the shared provider quota.
 */
export function useJobSearch(request: JobSearchRequestDto | null) {
  const repository = useJobRepository()
  return useQuery({
    queryKey: [...jobsQueryKey, 'search', request],
    queryFn: request === null ? skipToken : () => repository.searchJobs(request),
    placeholderData: keepPreviousData,
    retry: false,
  })
}

export function useJob(jobId: string) {
  const repository = useJobRepository()
  return useQuery({
    queryKey: [...jobsQueryKey, 'detail', jobId],
    queryFn: () => repository.getJob(jobId),
    retry: false,
  })
}
