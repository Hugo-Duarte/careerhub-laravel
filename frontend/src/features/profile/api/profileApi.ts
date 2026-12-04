import { ApiError, apiRequest, InvalidResponseError } from '../../../shared/api/client'
import type { ProfessionalProfileDto } from '../dtos/ProfessionalProfileDto'
import { isProfessionalProfileResponse } from './isProfessionalProfileResponse'

function toProfile(body: unknown): ProfessionalProfileDto {
  if (!isProfessionalProfileResponse(body)) {
    throw new InvalidResponseError('Unexpected profile response.', body)
  }
  return body.data
}

/** Returns null when the user has not created a profile yet. */
export async function getProfile(): Promise<ProfessionalProfileDto | null> {
  let body: unknown
  try {
    body = await apiRequest('/api/profile')
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) {
      return null
    }
    throw error
  }
  return toProfile(body)
}

/** Rejects with an ApiError: 409 if a profile already exists, 422 for invalid input. */
export async function createProfile(
  profile: ProfessionalProfileDto,
): Promise<ProfessionalProfileDto> {
  const body = await apiRequest('/api/profile', { method: 'POST', body: JSON.stringify(profile) })
  return toProfile(body)
}

/** Replaces the whole profile. Rejects with an ApiError: 404 if none exists, 422 for invalid input. */
export async function updateProfile(
  profile: ProfessionalProfileDto,
): Promise<ProfessionalProfileDto> {
  const body = await apiRequest('/api/profile', { method: 'PUT', body: JSON.stringify(profile) })
  return toProfile(body)
}
