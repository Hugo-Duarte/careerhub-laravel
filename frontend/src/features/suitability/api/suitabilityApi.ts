import { ApiError, apiRequest, InvalidResponseError } from '../../../shared/api/client'
import type { SuitabilityAssessmentDto } from '../dtos/SuitabilityAssessmentDto'
import { isSuitabilityAssessmentResponse } from './isSuitabilityAssessmentResponse'

/** Returns null when the user has no professional profile yet (409). Rejects with an ApiError: 404 if the job is missing. */
export async function getSavedJobSuitability(
  savedJobId: string,
): Promise<SuitabilityAssessmentDto | null> {
  let body: unknown
  try {
    body = await apiRequest(`/api/saved-jobs/${encodeURIComponent(savedJobId)}/suitability`)
  } catch (error) {
    if (error instanceof ApiError && error.status === 409) {
      return null
    }
    throw error
  }
  if (!isSuitabilityAssessmentResponse(body)) {
    throw new InvalidResponseError('Unexpected suitability response.', body)
  }
  return body.data
}
