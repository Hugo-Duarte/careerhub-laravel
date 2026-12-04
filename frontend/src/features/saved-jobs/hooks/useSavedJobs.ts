import {
  keepPreviousData,
  queryOptions,
  useMutation,
  useQuery,
  useQueryClient,
  type QueryClient,
} from '@tanstack/react-query'
import { isCurrentSession, sessionGeneration } from '../../../shared/session/sessionCache'
import type { SavedJobRepositoryContract } from '../contracts/SavedJobRepositoryContract'
import type { ImportJobRequestDto, ManualJobRequestDto, SavedJobDto } from '../dtos/SavedJobDto'
import { useSavedJobRepository } from './savedJobRepositoryContext'

export const savedJobsQueryKey = ['saved-jobs'] as const

const savedJobListQueryKey = [...savedJobsQueryKey, 'list'] as const

function savedJobListQuery(repository: SavedJobRepositoryContract, page: number) {
  return queryOptions({
    queryKey: [...savedJobListQueryKey, page],
    queryFn: () => repository.listSavedJobs(page),
    placeholderData: keepPreviousData,
  })
}

function savedJobQuery(repository: SavedJobRepositoryContract, id: string) {
  return queryOptions({
    queryKey: [...savedJobsQueryKey, 'detail', id],
    queryFn: () => repository.getSavedJob(id),
  })
}

export function useSavedJobs(page: number) {
  const repository = useSavedJobRepository()
  return useQuery(savedJobListQuery(repository, page))
}

export function useSavedJob(id: string) {
  const repository = useSavedJobRepository()
  return useQuery(savedJobQuery(repository, id))
}

/**
 * Applies a successful change to the cache only if the session that started it is still
 * current: a request that finishes after sign-out must not repopulate the next session.
 */
function useSavedJobMutation<TVariables, TResult>(
  mutate: (repository: SavedJobRepositoryContract, variables: TVariables) => Promise<TResult>,
  updateCache: (
    queryClient: QueryClient,
    repository: SavedJobRepositoryContract,
    result: TResult,
    variables: TVariables,
  ) => void,
) {
  const repository = useSavedJobRepository()
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (variables: TVariables) => mutate(repository, variables),
    onMutate: () => sessionGeneration(queryClient),
    onSuccess: (result, variables, generation) => {
      if (isCurrentSession(queryClient, generation)) {
        updateCache(queryClient, repository, result, variables)
        void queryClient.invalidateQueries({ queryKey: savedJobListQueryKey })
      }
    },
  })
}

function cacheSavedJob(
  queryClient: QueryClient,
  repository: SavedJobRepositoryContract,
  job: SavedJobDto,
): void {
  queryClient.setQueryData(savedJobQuery(repository, String(job.id)).queryKey, job)
}

export function useCreateManualJob() {
  return useSavedJobMutation(
    (repository, request: ManualJobRequestDto) => repository.createManualJob(request),
    cacheSavedJob,
  )
}

export function useUpdateManualJob() {
  return useSavedJobMutation(
    (repository, { id, request }: { id: string; request: ManualJobRequestDto }) =>
      repository.updateManualJob(id, request),
    cacheSavedJob,
  )
}

/** Saves a job from a search result; the backend fetches it from the provider. */
export function useImportJob() {
  return useSavedJobMutation(
    (repository, request: ImportJobRequestDto) => repository.importJob(request),
    cacheSavedJob,
  )
}

export function useDeleteSavedJob() {
  return useSavedJobMutation(
    (repository, id: string) => repository.deleteSavedJob(id),
    (queryClient, repository, _result, id) => {
      queryClient.removeQueries({ queryKey: savedJobQuery(repository, id).queryKey })
    },
  )
}
