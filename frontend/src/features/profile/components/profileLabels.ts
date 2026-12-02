import type { SkillCategory, WorkingArrangement } from '../dtos/ProfessionalProfileDto'

export const skillCategoryLabels: Record<SkillCategory, string> = {
  programming_language: 'Programming language',
  framework: 'Framework / library',
  database: 'Database',
  cloud_devops: 'Cloud / DevOps',
  tool: 'Tool',
  methodology: 'Methodology',
  soft_skill: 'Soft skill',
  other: 'Other',
}

export const workingArrangementLabels: Record<WorkingArrangement, string> = {
  remote: 'Remote',
  hybrid: 'Hybrid',
  on_site: 'On-site',
}
