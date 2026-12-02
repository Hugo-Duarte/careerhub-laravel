/** Mirrors App\Http\Resources\Auth\AuthenticatedUserResource. */
export interface AuthenticatedUserDto {
  id: number
  name: string
  email: string
}

/** Laravel API Resource responses use the default `data` envelope (docs/ARCHITECTURE.md, API and DTO contracts). */
export interface AuthenticatedUserResponseDto {
  data: AuthenticatedUserDto
}
