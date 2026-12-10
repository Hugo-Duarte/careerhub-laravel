import type {
  ApplicationStatus,
  JobApplicationDto,
  JobApplicationRequestDto,
} from '../dtos/JobApplicationDto'

export interface ApplicationFormState {
  status: ApplicationStatus
  appliedOn: string
  followUpOn: string
  notes: string
}

export const emptyApplicationForm: ApplicationFormState = {
  status: 'applied',
  appliedOn: '',
  followUpOn: '',
  notes: '',
}

export function toApplicationForm(application: JobApplicationDto): ApplicationFormState {
  return {
    status: application.status,
    appliedOn: application.applied_on ?? '',
    followUpOn: application.follow_up_on ?? '',
    notes: application.notes ?? '',
  }
}

function optional(value: string): string | null {
  const trimmed = value.trim()
  return trimmed === '' ? null : trimmed
}

export function toApplicationRequest(form: ApplicationFormState): JobApplicationRequestDto {
  return {
    status: form.status,
    applied_on: optional(form.appliedOn),
    follow_up_on: optional(form.followUpOn),
    notes: optional(form.notes),
  }
}
