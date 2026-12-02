import {
  contractTypes,
  skillCategories,
  workingArrangements,
  workingHoursOptions,
  type EmploymentDto,
  type JobPreferencesDto,
  type ProfessionalProfileDto,
  type ProfessionalProfileResponseDto,
  type SkillDto,
} from '../dtos/ProfessionalProfileDto'

type Guard<T> = (value: unknown) => value is T

const monthPattern = /^\d{4}-\d{2}$/

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value)
}

function isString(value: unknown): value is string {
  return typeof value === 'string'
}

function isInteger(value: unknown): value is number {
  return Number.isInteger(value)
}

function isMonth(value: unknown): value is string {
  return isString(value) && monthPattern.test(value)
}

function nullable<T>(guard: Guard<T>): Guard<T | null> {
  return (value: unknown): value is T | null => value === null || guard(value)
}

function listOf<T>(guard: Guard<T>): Guard<T[]> {
  return (value: unknown): value is T[] => Array.isArray(value) && value.every(guard)
}

function oneOf<T extends string>(allowed: readonly T[]): Guard<T> {
  return (value: unknown): value is T => allowed.some((option) => option === value)
}

function isSkill(value: unknown): value is SkillDto {
  return (
    isRecord(value) &&
    isString(value.name) &&
    oneOf(skillCategories)(value.category) &&
    nullable(isInteger)(value.years_of_experience)
  )
}

function isEmployment(value: unknown): value is EmploymentDto {
  return (
    isRecord(value) &&
    isString(value.employer) &&
    isString(value.job_title) &&
    nullable(isString)(value.location) &&
    isMonth(value.start_month) &&
    nullable(isMonth)(value.end_month) &&
    listOf(isString)(value.responsibilities) &&
    listOf(isString)(value.achievements)
  )
}

function isJobPreferences(value: unknown): value is JobPreferencesDto {
  return (
    isRecord(value) &&
    listOf(isString)(value.target_roles) &&
    listOf(isString)(value.preferred_locations) &&
    listOf(oneOf(contractTypes))(value.contract_types) &&
    listOf(oneOf(workingHoursOptions))(value.working_hours) &&
    listOf(oneOf(workingArrangements))(value.working_arrangements) &&
    nullable(isInteger)(value.salary_min_annual) &&
    nullable(isInteger)(value.salary_max_annual)
  )
}

function isProfessionalProfile(value: unknown): value is ProfessionalProfileDto {
  return (
    isRecord(value) &&
    isString(value.headline) &&
    nullable(isString)(value.current_role) &&
    nullable(isString)(value.summary) &&
    listOf(isSkill)(value.skills) &&
    listOf(isEmployment)(value.employments) &&
    isJobPreferences(value.preferences)
  )
}

export function isProfessionalProfileResponse(
  value: unknown,
): value is ProfessionalProfileResponseDto {
  return isRecord(value) && isProfessionalProfile(value.data)
}
