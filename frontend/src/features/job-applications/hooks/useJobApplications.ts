import {
  keepPreviousData,
  queryOptions,
  useMutation,
  useQuery,
  useQueryClient,
  type QueryClient,
} from '@tanstack/react-query'
import { isCurrentSession, sessionGeneration } from '../../../shared/session/sessionCache'
import {
  deleteJobApplication,
  getJobApplication,
  listJobApplications,
  trackJobApplication,
  updateJobApplication,
} from '../api/jobApplicationsApi'
import type {
  ApplicationStatus,
  JobApplicationDto,
  JobApplicationRequestDto,
  JobApplicationUpdateDto,
} from '../dtos/JobApplicationDto'

export const jobApplicationsQueryKey = ['job-applications'] as const
const jobApplicationListQueryKey = [...jobApplicationsQueryKey, 'list'] as const

function jobApplicationListQuery(page: number, status: ApplicationStatus | null) {
  return queryOptions({
    queryKey: [...jobApplicationListQueryKey, page, status],
    queryFn: () => listJobApplications(page, status),
    placeholderData: keepPreviousData,
  })
}

function jobApplicationQuery(savedJobId: string) {
  return queryOptions({
    queryKey: [...jobApplicationsQueryKey, 'saved-job', savedJobId],
    queryFn: () => getJobApplication(savedJobId),
  })
}

export function useJobApplications(page: number, status: ApplicationStatus | null) {
  return useQuery(jobApplicationListQuery(page, status))
}

/** The application tracked for a saved job, or null when there is none. */
export function useJobApplication(savedJobId: string) {
  return useQuery(jobApplicationQuery(savedJobId))
}

/** Results of a request that finishes after sign-out are discarded, as for saved jobs. */
function useJobApplicationMutation<TVariables extends { savedJobId: string }, TResult>(
  mutate: (variables: TVariables) => Promise<TResult>,
  cachedValue: (result: TResult) => JobApplicationDto | null,
) {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: mutate,
    onMutate: () => sessionGeneration(queryClient),
    onSuccess: (result, variables, generation) => {
      if (isCurrentSession(queryClient, generation)) {
        queryClient.setQueryData(
          jobApplicationQuery(variables.savedJobId).queryKey,
          cachedValue(result),
        )
        void queryClient.invalidateQueries({ queryKey: jobApplicationListQueryKey })
      }
    },
  })
}

export function useTrackJobApplication() {
  return useJobApplicationMutation(
    ({ savedJobId, request }: { savedJobId: string; request: JobApplicationRequestDto }) =>
      trackJobApplication(savedJobId, request),
    (application) => application,
  )
}

export function useUpdateJobApplication() {
  return useJobApplicationMutation(
    ({ savedJobId, request }: { savedJobId: string; request: JobApplicationUpdateDto }) =>
      updateJobApplication(savedJobId, request),
    (application) => application,
  )
}

export function useDeleteJobApplication() {
  return useJobApplicationMutation(
    ({ savedJobId }: { savedJobId: string }) => deleteJobApplication(savedJobId),
    () => null,
  )
}

/** Deleting a saved job also deletes its application (ADR 0012). */
export function invalidateJobApplications(queryClient: QueryClient): void {
  void queryClient.invalidateQueries({ queryKey: jobApplicationsQueryKey })
}
