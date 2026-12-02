import type { ContractType, WorkingHours } from '../../../shared/employment/employmentTerms'
import type {
  EmploymentDto,
  ProfessionalProfileDto,
  SkillCategory,
  SkillDto,
  WorkingArrangement,
} from '../dtos/ProfessionalProfileDto'

export interface SkillFormState {
  /** Client-only identity, so React keeps each row's inputs when another row is removed. */
  rowId: number
  name: string
  category: SkillCategory
  yearsOfExperience: string
}

export interface EmploymentFormState {
  rowId: number
  employer: string
  jobTitle: string
  location: string
  startMonth: string
  endMonth: string
  responsibilities: string
  achievements: string
}

export interface ProfileFormState {
  headline: string
  currentRole: string
  summary: string
  skills: SkillFormState[]
  employments: EmploymentFormState[]
  targetRoles: string
  preferredLocations: string
  contractTypes: ContractType[]
  workingHours: WorkingHours[]
  workingArrangements: WorkingArrangement[]
  salaryMinAnnual: string
  salaryMaxAnnual: string
}

/** The next row id not used by the given rows; derived from state, so rendering stays pure. */
export function nextRowId(rows: readonly { rowId: number }[]): number {
  return Math.max(-1, ...rows.map((row) => row.rowId)) + 1
}

export function emptySkill(rowId: number): SkillFormState {
  return { rowId, name: '', category: 'programming_language', yearsOfExperience: '' }
}

export function emptyEmployment(rowId: number): EmploymentFormState {
  return {
    rowId,
    employer: '',
    jobTitle: '',
    location: '',
    startMonth: '',
    endMonth: '',
    responsibilities: '',
    achievements: '',
  }
}

export function toFormState(profile: ProfessionalProfileDto | null): ProfileFormState {
  return {
    headline: profile?.headline ?? '',
    currentRole: profile?.current_role ?? '',
    summary: profile?.summary ?? '',
    skills: (profile?.skills ?? []).map((skill, index) => ({
      rowId: index,
      name: skill.name,
      category: skill.category,
      yearsOfExperience: numberToInput(skill.years_of_experience),
    })),
    employments: (profile?.employments ?? []).map((employment, index) => ({
      rowId: index,
      employer: employment.employer,
      jobTitle: employment.job_title,
      location: employment.location ?? '',
      startMonth: employment.start_month,
      endMonth: employment.end_month ?? '',
      responsibilities: employment.responsibilities.join('\n'),
      achievements: employment.achievements.join('\n'),
    })),
    targetRoles: (profile?.preferences.target_roles ?? []).join('\n'),
    preferredLocations: (profile?.preferences.preferred_locations ?? []).join('\n'),
    contractTypes: profile?.preferences.contract_types ?? [],
    workingHours: profile?.preferences.working_hours ?? [],
    workingArrangements: profile?.preferences.working_arrangements ?? [],
    salaryMinAnnual: numberToInput(profile?.preferences.salary_min_annual ?? null),
    salaryMaxAnnual: numberToInput(profile?.preferences.salary_max_annual ?? null),
  }
}

export function toProfileRequest(form: ProfileFormState): ProfessionalProfileDto {
  return {
    headline: form.headline.trim(),
    current_role: optionalText(form.currentRole),
    summary: optionalText(form.summary),
    skills: form.skills.map((skill): SkillDto => ({
      name: skill.name.trim(),
      category: skill.category,
      years_of_experience: inputToNumber(skill.yearsOfExperience),
    })),
    employments: form.employments.map((employment): EmploymentDto => ({
      employer: employment.employer.trim(),
      job_title: employment.jobTitle.trim(),
      location: optionalText(employment.location),
      start_month: employment.startMonth,
      end_month: employment.endMonth === '' ? null : employment.endMonth,
      responsibilities: lines(employment.responsibilities),
      achievements: lines(employment.achievements),
    })),
    preferences: {
      target_roles: lines(form.targetRoles),
      preferred_locations: lines(form.preferredLocations),
      contract_types: form.contractTypes,
      working_hours: form.workingHours,
      working_arrangements: form.workingArrangements,
      salary_min_annual: inputToNumber(form.salaryMinAnnual),
      salary_max_annual: inputToNumber(form.salaryMaxAnnual),
    },
  }
}

function lines(value: string): string[] {
  return value
    .split('\n')
    .map((line) => line.trim())
    .filter((line) => line !== '')
}

function optionalText(value: string): string | null {
  const trimmed = value.trim()
  return trimmed === '' ? null : trimmed
}

function numberToInput(value: number | null): string {
  return value === null ? '' : String(value)
}

function inputToNumber(value: string): number | null {
  return value.trim() === '' ? null : Number(value)
}
