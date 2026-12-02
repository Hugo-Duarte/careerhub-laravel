export const contractTypes = ['permanent', 'contract', 'temporary'] as const
export type ContractType = (typeof contractTypes)[number]

export const workingHoursOptions = ['full_time', 'part_time'] as const
export type WorkingHours = (typeof workingHoursOptions)[number]

export const contractTypeLabels: Record<ContractType, string> = {
  permanent: 'Permanent',
  contract: 'Contract',
  temporary: 'Temporary',
}

export const workingHoursLabels: Record<WorkingHours, string> = {
  full_time: 'Full-time',
  part_time: 'Part-time',
}
