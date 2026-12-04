import {
  contractTypes,
  workingHoursOptions,
  type ContractType,
  type WorkingHours,
} from '../../../shared/employment/employmentTerms'
import { salaryPeriods, type SalaryPeriod } from '../../../shared/salary/salary'
import type { ManualJobRequestDto, SavedJobDto } from '../dtos/SavedJobDto'

/** Form inputs as typed; an empty string means "not specified". */
export interface ManualJobFormState {
  title: string
  employerName: string
  location: string
  salaryMinimum: string
  salaryMaximum: string
  salaryCurrency: string
  salaryPeriod: SalaryPeriod | ''
  postedOn: string
  expiresOn: string
  description: string
  contractType: ContractType | ''
  workingHours: WorkingHours | ''
  listingUrl: string
}

export const salaryPeriodOptions = ['', ...salaryPeriods] as const
export const contractTypeOptions = ['', ...contractTypes] as const
export const workingHoursFormOptions = ['', ...workingHoursOptions] as const

export function toManualJobFormState(job: SavedJobDto | null): ManualJobFormState {
  return {
    title: job?.title ?? '',
    employerName: job?.employer_name ?? '',
    location: job?.location ?? '',
    salaryMinimum: numberToInput(job?.salary?.minimum),
    salaryMaximum: numberToInput(job?.salary?.maximum),
    salaryCurrency: job === null ? 'GBP' : (job.salary?.currency ?? ''),
    salaryPeriod: job === null ? 'year' : (job.salary?.period ?? ''),
    postedOn: job?.posted_on ?? '',
    expiresOn: job?.expires_on ?? '',
    description: job?.description ?? '',
    contractType: job?.contract_type ?? '',
    workingHours: job?.working_hours ?? '',
    listingUrl: job?.listing_url ?? '',
  }
}

/** A salary is sent only when an amount is given; currency and period alone are not a salary. */
export function toManualJobRequest(form: ManualJobFormState): ManualJobRequestDto {
  const minimum = inputToNumber(form.salaryMinimum)
  const maximum = inputToNumber(form.salaryMaximum)

  return {
    title: form.title.trim(),
    employer_name: optional(form.employerName),
    location: optional(form.location),
    salary:
      minimum === null && maximum === null
        ? null
        : {
            minimum,
            maximum,
            currency: optional(form.salaryCurrency)?.toUpperCase() ?? null,
            period: form.salaryPeriod === '' ? null : form.salaryPeriod,
          },
    posted_on: optional(form.postedOn),
    expires_on: optional(form.expiresOn),
    description: optional(form.description),
    contract_type: form.contractType === '' ? null : form.contractType,
    working_hours: form.workingHours === '' ? null : form.workingHours,
    listing_url: optional(form.listingUrl),
  }
}

function optional(value: string): string | null {
  const trimmed = value.trim()
  return trimmed === '' ? null : trimmed
}

function numberToInput(value: number | null | undefined): string {
  return value === null || value === undefined ? '' : String(value)
}

function inputToNumber(value: string): number | null {
  return value.trim() === '' ? null : Number(value)
}
