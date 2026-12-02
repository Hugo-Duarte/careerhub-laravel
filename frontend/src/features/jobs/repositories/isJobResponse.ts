import {
  isFiniteNumber,
  isInteger,
  isRecord,
  isString,
  listOf,
  nullable,
  oneOf,
} from '../../../shared/api/typeGuards'
import { contractTypes, workingHoursOptions } from '../../../shared/employment/employmentTerms'
import {
  salaryPeriods,
  type JobDetailResponseDto,
  type JobSearchMetaDto,
  type JobSearchResponseDto,
  type JobSummaryDto,
  type SalaryDto,
} from '../dtos/JobDto'

const datePattern = /^\d{4}-\d{2}-\d{2}$/

function isDate(value: unknown): value is string {
  return isString(value) && datePattern.test(value)
}

function isSalary(value: unknown): value is SalaryDto {
  return (
    isRecord(value) &&
    nullable(isFiniteNumber)(value.minimum) &&
    nullable(isFiniteNumber)(value.maximum) &&
    nullable(isString)(value.currency) &&
    nullable(oneOf(salaryPeriods))(value.period) &&
    nullable(isFiniteNumber)(value.annual_minimum) &&
    nullable(isFiniteNumber)(value.annual_maximum)
  )
}

function hasJobBasics(value: Record<string, unknown>): boolean {
  return (
    isString(value.id) &&
    isString(value.title) &&
    nullable(isString)(value.employer_name) &&
    nullable(isString)(value.location) &&
    nullable(isSalary)(value.salary) &&
    nullable(isDate)(value.posted_on) &&
    nullable(isDate)(value.expires_on) &&
    nullable(isString)(value.listing_url)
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
