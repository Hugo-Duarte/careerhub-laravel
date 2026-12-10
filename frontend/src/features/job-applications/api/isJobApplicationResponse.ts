import {
  isCalendarDate,
  isInteger,
  isRecord,
  isString,
  listOf,
  nullable,
  oneOf,
} from '../../../shared/api/typeGuards'
import {
  applicationStatuses,
  type JobApplicationDto,
  type JobApplicationJobDto,
  type JobApplicationListItemDto,
  type JobApplicationResponseDto,
  type JobApplicationsMetaDto,
  type JobApplicationsResponseDto,
} from '../dtos/JobApplicationDto'

function isTimestamp(value: unknown): value is string {
  return isString(value) && !Number.isNaN(Date.parse(value))
}

function hasApplicationFields(value: Record<string, unknown>): boolean {
  return (
    isInteger(value.id) &&
    isInteger(value.saved_job_id) &&
    oneOf(applicationStatuses)(value.status) &&
    nullable(isCalendarDate)(value.applied_on) &&
    nullable(isCalendarDate)(value.follow_up_on) &&
    nullable(isString)(value.notes) &&
    isInteger(value.version) &&
    isTimestamp(value.created_at) &&
    isTimestamp(value.updated_at)
  )
}

function isJobApplication(value: unknown): value is JobApplicationDto {
  return isRecord(value) && hasApplicationFields(value)
}

function isJob(value: unknown): value is JobApplicationJobDto {
  return (
    isRecord(value) &&
    isInteger(value.id) &&
    isString(value.title) &&
    nullable(isString)(value.employer_name) &&
    nullable(isString)(value.location) &&
    isString(value.source_name)
  )
}

function isListItem(value: unknown): value is JobApplicationListItemDto {
  return isRecord(value) && hasApplicationFields(value) && isJob(value.job)
}

function isMeta(value: unknown): value is JobApplicationsMetaDto {
  return (
    isRecord(value) &&
    isInteger(value.page) &&
    isInteger(value.per_page) &&
    isInteger(value.total) &&
    isInteger(value.total_pages)
  )
}

export function isJobApplicationResponse(value: unknown): value is JobApplicationResponseDto {
  return isRecord(value) && isJobApplication(value.data)
}

export function isJobApplicationsResponse(value: unknown): value is JobApplicationsResponseDto {
  return isRecord(value) && listOf(isListItem)(value.data) && isMeta(value.meta)
}
