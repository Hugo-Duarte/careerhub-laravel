/** In display order; any status may follow any other (ADR 0012). */
export const applicationStatuses = [
  'preparing',
  'applied',
  'interviewing',
  'offer',
  'accepted',
  'rejected',
  'withdrawn',
] as const

export type ApplicationStatus = (typeof applicationStatuses)[number]

/** Dates are `YYYY-MM-DD`; `created_at` and `updated_at` are ISO 8601 UTC timestamps. */
export interface JobApplicationDto {
  id: number
  saved_job_id: number
  status: ApplicationStatus
  applied_on: string | null
  follow_up_on: string | null
  notes: string | null
  /** Sent back with `id` on update; a different record or a stale version is rejected with 409. */
  version: number
  created_at: string
  updated_at: string
}

export interface JobApplicationResponseDto {
  data: JobApplicationDto
}

export interface JobApplicationJobDto {
  id: number
  title: string
  employer_name: string | null
  location: string | null
  source_name: string
}

export interface JobApplicationListItemDto extends JobApplicationDto {
  job: JobApplicationJobDto
}

export interface JobApplicationsMetaDto {
  page: number
  per_page: number
  total: number
  total_pages: number
}

export interface JobApplicationsResponseDto {
  data: JobApplicationListItemDto[]
  meta: JobApplicationsMetaDto
}

/** Body of `POST` and `PUT /api/saved-jobs/{id}/application` (full replacement). */
export interface JobApplicationRequestDto {
  status: ApplicationStatus
  applied_on: string | null
  follow_up_on: string | null
  notes: string | null
}

export interface JobApplicationUpdateDto extends JobApplicationRequestDto {
  id: number
  version: number
}
