import type { ContractType, WorkingHours } from '../../../shared/employment/employmentTerms'
import type { SalaryDto } from '../../../shared/salary/salary'

/** Dates are `YYYY-MM-DD`. Text fields are plain text from an external provider. */
export interface JobSummaryDto {
  id: string
  title: string
  employer_name: string | null
  location: string | null
  salary: SalaryDto | null
  posted_on: string | null
  expires_on: string | null
  summary: string | null
  listing_url: string | null
  /** Opaque provider identifier; sent back unchanged when saving the job. */
  source: string
}

export interface JobDetailDto {
  id: string
  title: string
  employer_name: string | null
  location: string | null
  salary: SalaryDto | null
  posted_on: string | null
  expires_on: string | null
  description: string
  contract_type: ContractType | null
  working_hours: WorkingHours | null
  listing_url: string | null
  external_application_url: string | null
  source: string
  source_name: string
}

export interface JobSearchMetaDto {
  page: number
  per_page: number
  total: number
  total_pages: number
}

export interface JobSearchResponseDto {
  data: JobSummaryDto[]
  meta: JobSearchMetaDto
}

export interface JobDetailResponseDto {
  data: JobDetailDto
}

/** Query parameters of `GET /api/jobs`; keywords or location is required. */
export interface JobSearchRequestDto {
  keywords?: string
  location?: string
  distance_miles?: number
  salary_min?: number
  salary_max?: number
  contract_types?: ContractType[]
  working_hours?: WorkingHours[]
  page?: number
}
