import type { ContractType, WorkingHours } from '../../../shared/employment/employmentTerms'
import type { SalaryDto, SalaryPeriod } from '../../../shared/salary/salary'

/** `manual` for jobs the user entered; otherwise the provider the job was saved from. */
export type SavedJobSource = string

/** Dates are `YYYY-MM-DD`; `saved_at` and `captured_at` are ISO 8601 UTC timestamps. */
export interface SavedJobSummaryDto {
  id: number
  source: SavedJobSource
  source_name: string
  provider_job_id: string | null
  title: string
  employer_name: string | null
  location: string | null
  salary: SalaryDto | null
  expires_on: string | null
  contract_type: ContractType | null
  working_hours: WorkingHours | null
  saved_at: string
}

export interface SavedJobDto extends SavedJobSummaryDto {
  posted_on: string | null
  description: string | null
  listing_url: string | null
  external_application_url: string | null
  /** Manual jobs are editable; provider snapshots are read-only. */
  is_editable: boolean
  /** When a provider snapshot was taken; null for manual jobs. */
  captured_at: string | null
}

export interface SavedJobsMetaDto {
  page: number
  per_page: number
  total: number
  total_pages: number
}

export interface SavedJobsResponseDto {
  data: SavedJobSummaryDto[]
  meta: SavedJobsMetaDto
}

export interface SavedJobResponseDto {
  data: SavedJobDto
}

/** Body of `POST /api/saved-jobs` and `PUT /api/saved-jobs/{id}` (full replacement). */
export interface ManualJobRequestDto {
  title: string
  employer_name: string | null
  location: string | null
  salary: {
    minimum: number | null
    maximum: number | null
    currency: string | null
    period: SalaryPeriod | null
  } | null
  posted_on: string | null
  expires_on: string | null
  description: string | null
  contract_type: ContractType | null
  working_hours: WorkingHours | null
  listing_url: string | null
}

/** Body of `POST /api/saved-jobs/imports`: the source and id from a job search result. */
export interface ImportJobRequestDto {
  source: string
  job_id: string
}
