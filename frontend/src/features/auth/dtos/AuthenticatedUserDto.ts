/** Mirrors App\Http\Resources\Auth\AuthenticatedUserResource. */
export interface AuthenticatedUserDto {
  id: number
  name: string
  email: string
}

/** Laravel API Resource responses use the default `data` envelope (ADR 0011). */
export interface AuthenticatedUserResponseDto {
  data: AuthenticatedUserDto
}
