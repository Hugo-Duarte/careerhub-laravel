import {
  contractTypes,
  workingHoursOptions,
  type ContractType,
  type WorkingHours,
} from '../../../shared/employment/employmentTerms'
import type { JobSearchRequestDto } from '../dtos/JobDto'

export interface JobSearchFormState {
  keywords: string
  location: string
  distanceMiles: string
  salaryMin: string
  salaryMax: string
  contractTypes: ContractType[]
  workingHours: WorkingHours[]
}

function optionalText(value: string | null): string | undefined {
  const trimmed = value?.trim() ?? ''
  return trimmed === '' ? undefined : trimmed
}

function optionalNumber(value: string | null): number | undefined {
  const text = optionalText(value)
  if (text === undefined) {
    return undefined
  }
  const number = Number(text)
  return Number.isFinite(number) ? number : undefined
}

function knownValues<T extends string>(values: string[], allowed: readonly T[]): T[] {
  return allowed.filter((option) => values.includes(option))
}

export function searchParamsToRequest(params: URLSearchParams): JobSearchRequestDto | null {
  const request: JobSearchRequestDto = {
    keywords: optionalText(params.get('keywords')),
    location: optionalText(params.get('location')),
    distance_miles: optionalNumber(params.get('distance_miles')),
    salary_min: optionalNumber(params.get('salary_min')),
    salary_max: optionalNumber(params.get('salary_max')),
    contract_types: knownValues(params.getAll('contract_types'), contractTypes),
    working_hours: knownValues(params.getAll('working_hours'), workingHoursOptions),
    page: optionalNumber(params.get('page')),
  }
  return request.keywords === undefined && request.location === undefined ? null : request
}

export function requestToSearchParams(request: JobSearchRequestDto): URLSearchParams {
  const params = new URLSearchParams()
  const scalars = [
    ['keywords', request.keywords],
    ['location', request.location],
    ['distance_miles', request.distance_miles],
    ['salary_min', request.salary_min],
    ['salary_max', request.salary_max],
  ] as const
  for (const [name, value] of scalars) {
    if (value !== undefined) {
      params.append(name, String(value))
    }
  }
  for (const type of request.contract_types ?? []) {
    params.append('contract_types', type)
  }
  for (const hours of request.working_hours ?? []) {
    params.append('working_hours', hours)
  }
  if (request.page !== undefined && request.page > 1) {
    params.append('page', String(request.page))
  }
  return params
}

export function requestToForm(request: JobSearchRequestDto | null): JobSearchFormState {
  const text = (value: string | number | undefined) => (value === undefined ? '' : String(value))
  return {
    keywords: text(request?.keywords),
    location: text(request?.location),
    distanceMiles: text(request?.distance_miles),
    salaryMin: text(request?.salary_min),
    salaryMax: text(request?.salary_max),
    contractTypes: request?.contract_types ?? [],
    workingHours: request?.working_hours ?? [],
  }
}

export function formToRequest(form: JobSearchFormState): JobSearchRequestDto {
  const location = optionalText(form.location)
  return {
    keywords: optionalText(form.keywords),
    location,
    distance_miles: location === undefined ? undefined : optionalNumber(form.distanceMiles),
    salary_min: optionalNumber(form.salaryMin),
    salary_max: optionalNumber(form.salaryMax),
    contract_types: knownValues(form.contractTypes, contractTypes),
    working_hours: knownValues(form.workingHours, workingHoursOptions),
  }
}
