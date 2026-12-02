import { ApiError, apiRequest } from '../../../shared/api/client'
import type { ProfileRepositoryContract } from '../contracts/ProfileRepositoryContract'
import type {
  ProfessionalProfileDto,
  ProfessionalProfileResponseDto,
} from '../dtos/ProfessionalProfileDto'

function isProfileResponse(value: unknown): value is ProfessionalProfileResponseDto {
  if (typeof value !== 'object' || value === null) {
    return false
  }
  const data = (value as Record<string, unknown>).data
  if (typeof data !== 'object' || data === null) {
    return false
  }
  const profile = data as Record<string, unknown>
  return (
    typeof profile.headline === 'string' &&
    Array.isArray(profile.skills) &&
    Array.isArray(profile.employments) &&
    typeof profile.preferences === 'object' &&
    profile.preferences !== null
  )
}

function toProfile(body: unknown, status: number): ProfessionalProfileDto {
  if (!isProfileResponse(body)) {
    throw new ApiError(status, 'Unexpected profile response.', body)
  }
  return body.data
}

export class ProfileRepository implements ProfileRepositoryContract {
  async getProfile(): Promise<ProfessionalProfileDto | null> {
    let body: unknown
    try {
      body = await apiRequest('/api/profile')
    } catch (error) {
      if (error instanceof ApiError && error.status === 404) {
        return null
      }
      throw error
    }
    return toProfile(body, 200)
  }

  async createProfile(profile: ProfessionalProfileDto): Promise<ProfessionalProfileDto> {
    const body = await apiRequest('/api/profile', { method: 'POST', body: JSON.stringify(profile) })
    return toProfile(body, 201)
  }

  async updateProfile(profile: ProfessionalProfileDto): Promise<ProfessionalProfileDto> {
    const body = await apiRequest('/api/profile', { method: 'PUT', body: JSON.stringify(profile) })
    return toProfile(body, 200)
  }
}
