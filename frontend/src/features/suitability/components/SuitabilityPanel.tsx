import { Link } from 'react-router'
import { ErrorAlert } from '../../../shared/components/ErrorAlert'
import { LoadingStatus } from '../../../shared/components/LoadingStatus'
import type {
  SuitabilityAssessmentDto,
  SuitabilityCriterion,
  SuitabilityOutcome,
} from '../dtos/SuitabilityAssessmentDto'
import { useSavedJobSuitability } from '../hooks/useSuitability'

const criterionLabels: Record<SuitabilityCriterion, string> = {
  contract_type: 'Contract type',
  working_hours: 'Working hours',
  salary: 'Salary',
  target_role: 'Target role',
  location: 'Location',
  working_arrangement: 'Working arrangement',
}

const outcomeLabels: Record<SuitabilityOutcome, string> = {
  pass: 'Match',
  fail: 'Mismatch',
  unknown: 'Unknown',
}

const overallLabels: Record<SuitabilityOutcome, string> = {
  pass: 'Matches your preferences',
  fail: 'Does not match your preferences',
  unknown: 'Not enough information to decide',
}

const outcomeClasses: Record<SuitabilityOutcome, string> = {
  pass: 'border-green-300 bg-green-50 text-green-900',
  fail: 'border-red-300 bg-red-50 text-red-900',
  unknown: 'border-slate-300 bg-slate-50 text-slate-700',
}

function OutcomeBadge({ outcome, children }: { outcome: SuitabilityOutcome; children: string }) {
  return (
    <span className={`rounded border px-2 py-0.5 text-sm font-medium ${outcomeClasses[outcome]}`}>
      {children}
    </span>
  )
}

function ProfileLink({ children }: { children: string }) {
  return (
    <Link to="/profile/edit" className="underline">
      {children}
    </Link>
  )
}

export function SuitabilityPanel({ savedJobId }: { savedJobId: string }) {
  const { data, isPending, isError, refetch, isFetching } = useSavedJobSuitability(savedJobId)

  return (
    <section aria-labelledby="suitability-heading" className="grid gap-3">
      <h2 id="suitability-heading" className="text-lg font-semibold">
        Suitability
      </h2>
      {isPending ? (
        <LoadingStatus>Checking this job against your preferences…</LoadingStatus>
      ) : isError ? (
        <ErrorAlert onRetry={() => void refetch()} isRetrying={isFetching}>
          The suitability assessment could not be loaded.
        </ErrorAlert>
      ) : data === null ? (
        <p>
          <ProfileLink>Create your professional profile</ProfileLink> to see how this job fits your
          job preferences.
        </p>
      ) : data.criteria.length === 0 ? (
        <p>
          Your profile has no job preferences to check this job against.{' '}
          <ProfileLink>Add job preferences</ProfileLink> to see how it fits.
        </p>
      ) : (
        <Assessment assessment={data} />
      )}
    </section>
  )
}

function Assessment({ assessment }: { assessment: SuitabilityAssessmentDto }) {
  return (
    <>
      <p className="flex flex-wrap items-center gap-2">
        <span className="font-medium">Overall:</span>
        <OutcomeBadge outcome={assessment.outcome}>
          {overallLabels[assessment.outcome]}
        </OutcomeBadge>
      </p>
      <ul className="grid gap-2">
        {assessment.criteria.map((criterion) => (
          <li key={criterion.criterion} className="grid gap-1 rounded border border-slate-200 p-3">
            <p className="flex flex-wrap items-center gap-2">
              <span className="font-medium">{criterionLabels[criterion.criterion]}</span>
              <OutcomeBadge outcome={criterion.outcome}>
                {outcomeLabels[criterion.outcome]}
              </OutcomeBadge>
            </p>
            <p className="text-slate-700">{criterion.explanation}</p>
          </li>
        ))}
      </ul>
      <p className="text-sm text-slate-600">
        A match means the job fits the preferences in your profile, not that you meet the job&apos;s
        requirements. Unknown means the job does not give enough information.{' '}
        <ProfileLink>Edit your preferences</ProfileLink>
      </p>
    </>
  )
}
