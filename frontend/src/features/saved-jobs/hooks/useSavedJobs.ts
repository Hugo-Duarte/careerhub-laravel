import {
  keepPreviousData,
  queryOptions,
  useMutation,
  useQuery,
  useQueryClient,
  type QueryClient,
} from '@tanstack/react-query'
import { isCurrentSession, sessionGeneration } from '../../../shared/session/sessionCache'
import { invalidateJobApplications } from '../../job-applications/hooks/useJobApplications'
import {
  createManualJob,
  deleteSavedJob,
  getSavedJob,
  importJob,
  listSavedJobs,
  updateManualJob,
} from '../api/savedJobsApi'
import type { ManualJobRequestDto, SavedJobDto } from '../dtos/SavedJobDto'

export const savedJobsQueryKey = ['saved-jobs'] as const
const savedJobListQueryKey = [...savedJobsQueryKey, 'list'] as const

function savedJobListQuery(page: number) {
  return queryOptions({
    queryKey: [...savedJobListQueryKey, page],
    queryFn: () => listSavedJobs(page),
    placeholderData: keepPreviousData,
  })
}

function savedJobQuery(id: string) {
  return queryOptions({
    queryKey: [...savedJobsQueryKey, 'detail', id],
    queryFn: () => getSavedJob(id),
  })
}

export function useSavedJobs(page: number) {
  return useQuery(savedJobListQuery(page))
}

export function useSavedJob(id: string) {
  return useQuery(savedJobQuery(id))
}

/**
 * Applies a successful change to the cache only if the session that started it is still
 * current: a request that finishes after sign-out must not repopulate the next session.
 */
function useSavedJobMutation<TVariables, TResult>(
  mutate: (variables: TVariables) => Promise<TResult>,
  updateCache: (queryClient: QueryClient, result: TResult, variables: TVariables) => void,
) {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: mutate,
    onMutate: () => sessionGeneration(queryClient),
    onSuccess: (result, variables, generation) => {
      if (isCurrentSession(queryClient, generation)) {
        updateCache(queryClient, result, variables)
        void queryClient.invalidateQueries({ queryKey: savedJobListQueryKey })
      }
    },
  })
}

function cacheSavedJob(queryClient: QueryClient, job: SavedJobDto): void {
  queryClient.setQueryData(savedJobQuery(String(job.id)).queryKey, job)
}

export function useCreateManualJob() {
  return useSavedJobMutation(createManualJob, cacheSavedJob)
}

export function useUpdateManualJob() {
  return useSavedJobMutation(
    ({ id, request }: { id: string; request: ManualJobRequestDto }) => updateManualJob(id, request),
    cacheSavedJob,
  )
}

/** Saves a job from a search result; the backend fetches it from the provider. */
export function useImportJob() {
  return useSavedJobMutation(importJob, cacheSavedJob)
}

export function useDeleteSavedJob() {
  return useSavedJobMutation(deleteSavedJob, (queryClient, _result, id: string) => {
    queryClient.removeQueries({ queryKey: savedJobQuery(id).queryKey })
    invalidateJobApplications(queryClient)
  })
}
