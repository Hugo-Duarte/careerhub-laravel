import { ApiError, apiRequest, InvalidResponseError } from '../../../shared/api/client'
import type {
  ImportJobRequestDto,
  ManualJobRequestDto,
  SavedJobDto,
  SavedJobsResponseDto,
} from '../dtos/SavedJobDto'
import { isSavedJobResponse, isSavedJobsResponse } from './isSavedJobResponse'

function toSavedJob(body: unknown): SavedJobDto {
  if (!isSavedJobResponse(body)) {
    throw new InvalidResponseError('Unexpected saved job response.', body)
  }
  return body.data
}

function savedJobPath(id: string): string {
  return `/api/saved-jobs/${encodeURIComponent(id)}`
}

export async function listSavedJobs(page: number): Promise<SavedJobsResponseDto> {
  const body = await apiRequest(`/api/saved-jobs?page=${String(page)}`)
  if (!isSavedJobsResponse(body)) {
    throw new InvalidResponseError('Unexpected saved jobs response.', body)
  }
  return body
}

/** Returns null when the job does not exist or belongs to someone else. */
export async function getSavedJob(id: string): Promise<SavedJobDto | null> {
  let body: unknown
  try {
    body = await apiRequest(savedJobPath(id))
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) {
      return null
    }
    throw error
  }
  return toSavedJob(body)
}

/** Rejects with an ApiError: 422 for invalid fields. */
export async function createManualJob(request: ManualJobRequestDto): Promise<SavedJobDto> {
  const body = await apiRequest('/api/saved-jobs', {
    method: 'POST',
    body: JSON.stringify(request),
  })
  return toSavedJob(body)
}

/** Rejects with an ApiError: 404 if missing, 409 for a provider snapshot, 422 for invalid fields. */
export async function updateManualJob(
  id: string,
  request: ManualJobRequestDto,
): Promise<SavedJobDto> {
  const body = await apiRequest(savedJobPath(id), {
    method: 'PUT',
    body: JSON.stringify(request),
  })
  return toSavedJob(body)
}

/** Rejects with an ApiError: 404 if the job is gone, 409 if already saved, 429, 502 or 503 when the provider is unavailable. */
export async function importJob(request: ImportJobRequestDto): Promise<SavedJobDto> {
  const body = await apiRequest('/api/saved-jobs/imports', {
    method: 'POST',
    body: JSON.stringify(request),
  })
  return toSavedJob(body)
}

/** Rejects with an ApiError: 404 if missing. */
export async function deleteSavedJob(id: string): Promise<void> {
  await apiRequest(savedJobPath(id), { method: 'DELETE' })
}
