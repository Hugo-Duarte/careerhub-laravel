import type { ContractType, WorkingHours } from '../../../shared/employment/employmentTerms'
import { contractTypeLabels, workingHoursLabels } from '../../../shared/employment/employmentTerms'
import type { SalaryPeriod } from '../../../shared/salary/salary'

const notSpecified = 'Not specified'

export const salaryPeriodFormLabels: Record<SalaryPeriod | '', string> = {
  '': notSpecified,
  hour: 'Per hour',
  day: 'Per day',
  week: 'Per week',
  month: 'Per month',
  year: 'Per year',
}

export const contractTypeFormLabels: Record<ContractType | '', string> = {
  '': notSpecified,
  ...contractTypeLabels,
}

export const workingHoursFormLabels: Record<WorkingHours | '', string> = {
  '': notSpecified,
  ...workingHoursLabels,
}

export function formatTimestamp(timestamp: string): string {
  return new Date(timestamp).toLocaleString('en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    timeZone: 'UTC',
    timeZoneName: 'short',
  })
}
