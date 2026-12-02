import { ApiError, apiRequest, InvalidResponseError } from '../../../shared/api/client'
import { isInteger, isRecord, isString } from '../../../shared/api/typeGuards'
import type { AuthRepositoryContract } from '../contracts/AuthRepositoryContract'
import type {
  AuthenticatedUserDto,
  AuthenticatedUserResponseDto,
} from '../dtos/AuthenticatedUserDto'
import type { LoginRequestDto } from '../dtos/LoginRequestDto'

function isUserResponse(value: unknown): value is AuthenticatedUserResponseDto {
  return (
    isRecord(value) &&
    isRecord(value.data) &&
    isInteger(value.data.id) &&
    isString(value.data.name) &&
    isString(value.data.email)
  )
}

function toUser(body: unknown): AuthenticatedUserDto {
  if (!isUserResponse(body)) {
    throw new InvalidResponseError('Unexpected user response.', body)
  }
  return body.data
}

/** Sanctum SPA cookie authentication over the same-origin /api and /sanctum proxy. */
export class AuthRepository implements AuthRepositoryContract {
  async login(request: LoginRequestDto): Promise<AuthenticatedUserDto> {
    // Initialise the session and the XSRF-TOKEN cookie before the state-changing request.
    await apiRequest('/sanctum/csrf-cookie')
    const body = await apiRequest('/api/auth/login', {
      method: 'POST',
      body: JSON.stringify(request),
    })
    return toUser(body)
  }

  async logout(): Promise<void> {
    try {
      await apiRequest('/api/auth/logout', { method: 'POST' })
    } catch (error) {
      if (error instanceof ApiError && error.status === 401) {
        return
      }
      throw error
    }
  }

  async getCurrentUser(): Promise<AuthenticatedUserDto | null> {
    let body: unknown
    try {
      body = await apiRequest('/api/user')
    } catch (error) {
      if (error instanceof ApiError && error.status === 401) {
        return null
      }
      throw error
    }
    return toUser(body)
  }
}
