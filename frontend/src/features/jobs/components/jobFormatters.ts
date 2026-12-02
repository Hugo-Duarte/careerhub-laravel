import { ApiError } from '../../../shared/api/client'
import type { SalaryDto, SalaryPeriod } from '../dtos/JobDto'

const periodLabels: Record<SalaryPeriod, string> = {
  hour: 'per hour',
  day: 'per day',
  week: 'per week',
  month: 'per month',
  year: 'per year',
}

function formatAmount(amount: number, currency: string | null): string {
  if (currency === null) {
    return amount.toLocaleString('en-GB', { maximumFractionDigits: 2 })
  }
  try {
    return amount.toLocaleString('en-GB', {
      style: 'currency',
      currency,
      maximumFractionDigits: Number.isInteger(amount) ? 0 : 2,
    })
  } catch {
    return `${amount.toLocaleString('en-GB', { maximumFractionDigits: 2 })} ${currency}`
  }
}

/** Shows only what the provider published: no assumed currency or period. */
export function formatSalary(salary: SalaryDto | null): string {
  if (salary === null || (salary.minimum === null && salary.maximum === null)) {
    return 'Salary not specified'
  }
  const { minimum, maximum, currency, period } = salary
  const range =
    minimum !== null && maximum !== null && minimum !== maximum
      ? `${formatAmount(minimum, currency)} – ${formatAmount(maximum, currency)}`
      : minimum !== null && maximum !== null
        ? formatAmount(minimum, currency)
        : minimum !== null
          ? `From ${formatAmount(minimum, currency)}`
          : `Up to ${formatAmount(maximum ?? 0, currency)}`
  return period === null ? range : `${range} ${periodLabels[period]}`
}

export function formatDate(date: string): string {
  return new Date(`${date}T00:00:00Z`).toLocaleDateString('en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
  })
}

export function safeExternalUrl(url: string | null): string | null {
  if (url === null) {
    return null
  }
  try {
    return new URL(url).protocol === 'https:' ? url : null
  } catch {
    return null
  }
}

export function jobErrorMessage(error: unknown): string {
  if (error instanceof ApiError) {
    if (error.isNetworkError) {
      return 'CareerHub could not be reached. Check your connection and try again.'
    }
    if (error.status === 429) {
      return 'Too many job searches in a short time. Please wait a minute and try again.'
    }
    if (error.status === 502 || error.status === 503) {
      return 'Job search is temporarily unavailable. Please try again shortly.'
    }
    if (error.status === 422) {
      return 'Please check your search criteria.'
    }
  }
  return 'Jobs could not be loaded.'
}
