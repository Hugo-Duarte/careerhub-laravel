import type { ProfessionalProfileDto } from '../dtos/ProfessionalProfileDto'

export interface ProfileRepositoryContract {
  /** Returns null when the user has not created a profile yet. */
  getProfile(): Promise<ProfessionalProfileDto | null>

  /** Rejects with an ApiError: 409 if a profile already exists, 422 for invalid input. */
  createProfile(profile: ProfessionalProfileDto): Promise<ProfessionalProfileDto>

  /** Replaces the whole profile. Rejects with an ApiError: 404 if none exists, 422 for invalid input. */
  updateProfile(profile: ProfessionalProfileDto): Promise<ProfessionalProfileDto>
}
