import {
  isInteger,
  isRecord,
  isString,
  listOf,
  nullable,
  oneOf,
} from '../../../shared/api/typeGuards'
import { contractTypes, workingHoursOptions } from '../../../shared/employment/employmentTerms'
import {
  skillCategories,
  workingArrangements,
  type EmploymentDto,
  type JobPreferencesDto,
  type ProfessionalProfileDto,
  type ProfessionalProfileResponseDto,
  type SkillDto,
} from '../dtos/ProfessionalProfileDto'

const monthPattern = /^\d{4}-\d{2}$/

function isMonth(value: unknown): value is string {
  return isString(value) && monthPattern.test(value)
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
