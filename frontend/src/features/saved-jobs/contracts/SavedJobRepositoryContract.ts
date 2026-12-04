import type {
  ImportJobRequestDto,
  ManualJobRequestDto,
  SavedJobDto,
  SavedJobsResponseDto,
} from '../dtos/SavedJobDto'

export interface SavedJobRepositoryContract {
  listSavedJobs(page: number): Promise<SavedJobsResponseDto>

  /** Returns null when the job does not exist or belongs to someone else. */
  getSavedJob(id: string): Promise<SavedJobDto | null>

  /** Rejects with an ApiError: 422 for invalid fields. */
  createManualJob(request: ManualJobRequestDto): Promise<SavedJobDto>

  /** Rejects with an ApiError: 404 if missing, 409 for a provider snapshot, 422 for invalid fields. */
  updateManualJob(id: string, request: ManualJobRequestDto): Promise<SavedJobDto>

  /** Rejects with an ApiError: 404 if the job is gone, 409 if already saved, 429, 502 or 503 when the provider is unavailable. */
  importJob(request: ImportJobRequestDto): Promise<SavedJobDto>

  /** Rejects with an ApiError: 404 if missing. */
  deleteSavedJob(id: string): Promise<void>
}
