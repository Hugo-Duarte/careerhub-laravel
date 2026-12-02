import { ApiError, apiRequest } from '../../../shared/api/client'
import type { AuthRepositoryContract } from '../contracts/AuthRepositoryContract'
import type {
  AuthenticatedUserDto,
  AuthenticatedUserResponseDto,
} from '../dtos/AuthenticatedUserDto'
import type { LoginRequestDto } from '../dtos/LoginRequestDto'

function isUserResponse(value: unknown): value is AuthenticatedUserResponseDto {
  if (typeof value !== 'object' || value === null) {
    return false
  }
  const data = (value as Record<string, unknown>).data
  if (typeof data !== 'object' || data === null) {
    return false
  }
  const user = data as Record<string, unknown>
  return (
    typeof user.id === 'number' && typeof user.name === 'string' && typeof user.email === 'string'
  )
}

function toUser(body: unknown, status: number): AuthenticatedUserDto {
  if (!isUserResponse(body)) {
    throw new ApiError(status, 'Unexpected user response.', body)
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
    return toUser(body, 200)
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
    return toUser(body, 200)
  }
}
