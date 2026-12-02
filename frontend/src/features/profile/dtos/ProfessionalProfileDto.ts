export const skillCategories = [
  'programming_language',
  'framework',
  'database',
  'cloud_devops',
  'tool',
  'methodology',
  'soft_skill',
  'other',
] as const
export type SkillCategory = (typeof skillCategories)[number]

export const contractTypes = ['permanent', 'contract', 'temporary'] as const
export type ContractType = (typeof contractTypes)[number]

export const workingHoursOptions = ['full_time', 'part_time'] as const
export type WorkingHours = (typeof workingHoursOptions)[number]

export const workingArrangements = ['remote', 'hybrid', 'on_site'] as const
export type WorkingArrangement = (typeof workingArrangements)[number]

export interface SkillDto {
  name: string
  category: SkillCategory
  years_of_experience: number | null
}

/** Months are `YYYY-MM`; a null `end_month` marks the current role. */
export interface EmploymentDto {
  employer: string
  job_title: string
  location: string | null
  start_month: string
  end_month: string | null
  responsibilities: string[]
  achievements: string[]
}

/** Salaries are whole GBP per year (ADR 0013). */
export interface JobPreferencesDto {
  target_roles: string[]
  preferred_locations: string[]
  contract_types: ContractType[]
  working_hours: WorkingHours[]
  working_arrangements: WorkingArrangement[]
  salary_min_annual: number | null
  salary_max_annual: number | null
}

/** Mirrors App\Http\Resources\Profiles\ProfessionalProfileResource and the request body of POST/PUT /api/profile. */
export interface ProfessionalProfileDto {
  headline: string
  current_role: string | null
  summary: string | null
  skills: SkillDto[]
  employments: EmploymentDto[]
  preferences: JobPreferencesDto
}

export interface ProfessionalProfileResponseDto {
  data: ProfessionalProfileDto
}
