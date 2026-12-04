import { queryOptions, useQuery } from '@tanstack/react-query'
import { getSavedJobSuitability } from '../api/suitabilityApi'

/**
 * The profile and manual jobs are edited on other pages, so the assessment is discarded
 * as soon as the panel unmounts and always reloaded from current data (ADR 0011).
 */
function savedJobSuitabilityQuery(savedJobId: string) {
  return queryOptions({
    queryKey: ['suitability', 'saved-job', savedJobId],
    queryFn: () => getSavedJobSuitability(savedJobId),
    gcTime: 0,
  })
}

export function useSavedJobSuitability(savedJobId: string) {
  return useQuery(savedJobSuitabilityQuery(savedJobId))
}
