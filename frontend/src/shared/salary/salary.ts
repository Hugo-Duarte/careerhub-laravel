import { isFiniteNumber, isRecord, isString, nullable, oneOf } from '../api/typeGuards'

export const salaryPeriods = ['hour', 'day', 'week', 'month', 'year'] as const
export type SalaryPeriod = (typeof salaryPeriods)[number]

/** Amounts are exactly as the source published them; unknown values are null. */
export interface SalaryDto {
  minimum: number | null
  maximum: number | null
  currency: string | null
  period: SalaryPeriod | null
  annual_minimum: number | null
  annual_maximum: number | null
}

export function isSalary(value: unknown): value is SalaryDto {
  return (
    isRecord(value) &&
    nullable(isFiniteNumber)(value.minimum) &&
    nullable(isFiniteNumber)(value.maximum) &&
    nullable(isString)(value.currency) &&
    nullable(oneOf(salaryPeriods))(value.period) &&
    nullable(isFiniteNumber)(value.annual_minimum) &&
    nullable(isFiniteNumber)(value.annual_maximum)
  )
}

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

/** Shows only what the source published: no assumed currency or period. */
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
