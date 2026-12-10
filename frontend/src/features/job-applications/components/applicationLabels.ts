import type { ApplicationStatus } from '../dtos/JobApplicationDto'

export const applicationStatusLabels: Record<ApplicationStatus, string> = {
  preparing: 'Preparing',
  applied: 'Applied',
  interviewing: 'Interviewing',
  offer: 'Offer received',
  accepted: 'Offer accepted',
  rejected: 'Rejected',
  withdrawn: 'Withdrawn',
}

const finalStatuses: readonly ApplicationStatus[] = ['accepted', 'rejected', 'withdrawn']

export function isFinalStatus(status: ApplicationStatus): boolean {
  return finalStatuses.includes(status)
}

/** Today's date on the user's device, as `YYYY-MM-DD`. */
export function localToday(now: Date = new Date()): string {
  const month = String(now.getMonth() + 1).padStart(2, '0')
  const day = String(now.getDate()).padStart(2, '0')
  return `${String(now.getFullYear())}-${month}-${day}`
}

/** A follow-up is due on or after its date while the process is still open. */
export function isFollowUpDue(
  status: ApplicationStatus,
  followUpOn: string | null,
  today: string = localToday(),
): boolean {
  return followUpOn !== null && followUpOn <= today && !isFinalStatus(status)
}
