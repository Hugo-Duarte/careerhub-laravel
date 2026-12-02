import type { AuthenticatedUserDto } from '../dtos/AuthenticatedUserDto'
import type { LoginRequestDto } from '../dtos/LoginRequestDto'

export interface AuthRepositoryContract {
  /** Starts an authenticated session. Rejects with an ApiError (e.g. 422, 429). */
  login(request: LoginRequestDto): Promise<AuthenticatedUserDto>

  /** Ends the session. Resolves even if the session had already expired. */
  logout(): Promise<void>

  /** Returns the authenticated user, or null when there is no session. */
  getCurrentUser(): Promise<AuthenticatedUserDto | null>
}
