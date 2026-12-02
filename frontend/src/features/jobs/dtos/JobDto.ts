import type { ContractType, WorkingHours } from '../../../shared/employment/employmentTerms'

export const salaryPeriods = ['hour', 'day', 'week', 'month', 'year'] as const
export type SalaryPeriod = (typeof salaryPeriods)[number]

/** Amounts are exactly as the provider published them; unknown values are null. */
export interface SalaryDto {
  minimum: number | null
  maximum: number | null
  currency: string | null
  period: SalaryPeriod | null
  annual_minimum: number | null
  annual_maximum: number | null
}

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
