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
import type {
  SavedJobDto,
  SavedJobResponseDto,
  SavedJobsMetaDto,
  SavedJobsResponseDto,
  SavedJobSummaryDto,
} from '../dtos/SavedJobDto'

function isTimestamp(value: unknown): value is string {
  return isString(value) && !Number.isNaN(Date.parse(value))
}

function hasSummaryFields(value: Record<string, unknown>): boolean {
  return (
    isInteger(value.id) &&
    isString(value.source) &&
    isString(value.source_name) &&
    nullable(isString)(value.provider_job_id) &&
    isString(value.title) &&
    nullable(isString)(value.employer_name) &&
    nullable(isString)(value.location) &&
    nullable(isSalary)(value.salary) &&
    nullable(isCalendarDate)(value.expires_on) &&
    nullable(oneOf(contractTypes))(value.contract_type) &&
    nullable(oneOf(workingHoursOptions))(value.working_hours) &&
    isTimestamp(value.saved_at)
  )
}

function isSavedJobSummary(value: unknown): value is SavedJobSummaryDto {
  return isRecord(value) && hasSummaryFields(value)
}

function isSavedJob(value: unknown): value is SavedJobDto {
  return (
    isRecord(value) &&
    hasSummaryFields(value) &&
    nullable(isCalendarDate)(value.posted_on) &&
    nullable(isString)(value.description) &&
    nullable(isString)(value.listing_url) &&
    nullable(isString)(value.external_application_url) &&
    typeof value.is_editable === 'boolean' &&
    nullable(isTimestamp)(value.captured_at)
  )
}

function isMeta(value: unknown): value is SavedJobsMetaDto {
  return (
    isRecord(value) &&
    isInteger(value.page) &&
    isInteger(value.per_page) &&
    isInteger(value.total) &&
    isInteger(value.total_pages)
  )
}

export function isSavedJobsResponse(value: unknown): value is SavedJobsResponseDto {
  return isRecord(value) && listOf(isSavedJobSummary)(value.data) && isMeta(value.meta)
}

export function isSavedJobResponse(value: unknown): value is SavedJobResponseDto {
  return isRecord(value) && isSavedJob(value.data)
}
