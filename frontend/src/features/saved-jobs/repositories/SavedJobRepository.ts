import { ApiError, apiRequest, InvalidResponseError } from '../../../shared/api/client'
import type { SavedJobRepositoryContract } from '../contracts/SavedJobRepositoryContract'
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

export class SavedJobRepository implements SavedJobRepositoryContract {
  async listSavedJobs(page: number): Promise<SavedJobsResponseDto> {
    const body = await apiRequest(`/api/saved-jobs?page=${String(page)}`)
    if (!isSavedJobsResponse(body)) {
      throw new InvalidResponseError('Unexpected saved jobs response.', body)
    }
    return body
  }

  async getSavedJob(id: string): Promise<SavedJobDto | null> {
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

  async createManualJob(request: ManualJobRequestDto): Promise<SavedJobDto> {
    const body = await apiRequest('/api/saved-jobs', {
      method: 'POST',
      body: JSON.stringify(request),
    })
    return toSavedJob(body)
  }

  async updateManualJob(id: string, request: ManualJobRequestDto): Promise<SavedJobDto> {
    const body = await apiRequest(savedJobPath(id), {
      method: 'PUT',
      body: JSON.stringify(request),
    })
    return toSavedJob(body)
  }

  async importJob(request: ImportJobRequestDto): Promise<SavedJobDto> {
    const body = await apiRequest('/api/saved-jobs/imports', {
      method: 'POST',
      body: JSON.stringify(request),
    })
    return toSavedJob(body)
  }

  async deleteSavedJob(id: string): Promise<void> {
    await apiRequest(savedJobPath(id), { method: 'DELETE' })
  }
}
