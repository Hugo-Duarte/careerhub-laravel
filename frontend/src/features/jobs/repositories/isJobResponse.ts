import {
  isCalendarDate,
  isInteger,
  isRecord,
  isString,
  listOf,
  nullable,
  oneOf,
} from '../../../shared/api/typeGuards'
import { contractTypes, workingHoursOptions } from '../../../shared/employment/employmentTerms'
import { isSalary } from '../../../shared/salary/salary'
import {
  type JobDetailResponseDto,
  type JobSearchMetaDto,
  type JobSearchResponseDto,
  type JobSummaryDto,
} from '../dtos/JobDto'

function hasJobBasics(value: Record<string, unknown>): boolean {
  return (
    isString(value.id) &&
    isString(value.title) &&
    nullable(isString)(value.employer_name) &&
    nullable(isString)(value.location) &&
    nullable(isSalary)(value.salary) &&
    nullable(isCalendarDate)(value.posted_on) &&
    nullable(isCalendarDate)(value.expires_on) &&
    nullable(isString)(value.listing_url) &&
    isString(value.source)
  )
}

function isJobSummary(value: unknown): value is JobSummaryDto {
  return isRecord(value) && hasJobBasics(value) && nullable(isString)(value.summary)
}

function isMeta(value: unknown): value is JobSearchMetaDto {
  return (
    isRecord(value) &&
    isInteger(value.page) &&
    isInteger(value.per_page) &&
    isInteger(value.total) &&
    isInteger(value.total_pages)
  )
}

export function isJobSearchResponse(value: unknown): value is JobSearchResponseDto {
  return isRecord(value) && listOf(isJobSummary)(value.data) && isMeta(value.meta)
}

export function isJobDetailResponse(value: unknown): value is JobDetailResponseDto {
  if (!isRecord(value) || !isRecord(value.data)) {
    return false
  }
  const job = value.data
  return (
    hasJobBasics(job) &&
    isString(job.description) &&
    nullable(oneOf(contractTypes))(job.contract_type) &&
    nullable(oneOf(workingHoursOptions))(job.working_hours) &&
    nullable(isString)(job.external_application_url) &&
    isString(job.source_name)
  )
}
