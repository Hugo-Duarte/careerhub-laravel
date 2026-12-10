import { Link, useSearchParams } from 'react-router'
import { oneOf } from '../../../shared/api/typeGuards'
import { ErrorAlert } from '../../../shared/components/ErrorAlert'
import { SelectField } from '../../../shared/components/FormFields'
import { LoadingStatus } from '../../../shared/components/LoadingStatus'
import { PageTitle } from '../../../shared/components/PageTitle'
import { Pagination } from '../../../shared/components/Pagination'
import { formatDate } from '../../../shared/formatting/formatters'
import { applicationStatusLabels, isFollowUpDue } from '../components/applicationLabels'
import {
  applicationStatuses,
  type ApplicationStatus,
  type JobApplicationListItemDto,
} from '../dtos/JobApplicationDto'
import { useJobApplications } from '../hooks/useJobApplications'

type StatusFilter = ApplicationStatus | 'all'

const statusFilters: readonly StatusFilter[] = ['all', ...applicationStatuses]

const statusFilterLabels: Record<StatusFilter, string> = {
  all: 'All statuses',
  ...applicationStatusLabels,
}

function pageFrom(searchParams: URLSearchParams): number {
  const page = Number(searchParams.get('page') ?? '1')
  return Number.isInteger(page) && page >= 1 ? page : 1
}

function statusFrom(searchParams: URLSearchParams): ApplicationStatus | null {
  const status = searchParams.get('status')
  return oneOf(applicationStatuses)(status) ? status : null
}

export function JobApplicationsPage() {
  const [searchParams, setSearchParams] = useSearchParams()
  const page = pageFrom(searchParams)
  const status = statusFrom(searchParams)
  const { data, isPending, isError, refetch, isFetching, isPlaceholderData } = useJobApplications(
    page,
    status,
  )

  return (
    <main className="mx-auto grid max-w-3xl gap-6 p-6">
      <PageTitle>Applications</PageTitle>
      <h1 className="text-2xl font-semibold">Applications</h1>
      <div className="max-w-xs">
        <SelectField
          label="Status"
          value={status ?? 'all'}
          options={statusFilters}
          labels={statusFilterLabels}
          onChange={(next) => {
            setSearchParams(next === 'all' ? {} : { status: next })
          }}
        />
      </div>
      {isPending ? (
        <LoadingStatus>Loading your applications…</LoadingStatus>
      ) : isError ? (
        <ErrorAlert onRetry={() => void refetch()} isRetrying={isFetching}>
          Your applications could not be loaded.
        </ErrorAlert>
      ) : data.data.length === 0 ? (
        status === null ? (
          <p className="text-slate-700">
            You are not tracking any applications yet. Open one of your{' '}
            <Link to="/saved-jobs" className="underline">
              saved jobs
            </Link>{' '}
            to track your application for it.
          </p>
        ) : (
          <p className="text-slate-700">No applications have this status.</p>
        )
      ) : (
        <>
          <p className="text-slate-600">
            {data.meta.total === 1 ? '1 application' : `${String(data.meta.total)} applications`}
          </p>
          <div className="grid gap-3" aria-busy={isPlaceholderData}>
            {data.data.map((application) => (
              <ApplicationCard key={application.saved_job_id} application={application} />
            ))}
          </div>
          <Pagination
            page={data.meta.page}
            totalPages={data.meta.total_pages}
            disabled={isPlaceholderData}
            onPageChange={(next) => {
              setSearchParams(
                status === null ? { page: String(next) } : { status, page: String(next) },
              )
            }}
          />
        </>
      )}
    </main>
  )
}

function ApplicationCard({ application }: { application: JobApplicationListItemDto }) {
  const { job } = application
  const details = [job.employer_name, job.location].filter((value) => value !== null).join(' · ')
  const headingId = `application-${String(application.saved_job_id)}`
  const dates = [
    application.applied_on === null ? null : `Applied ${formatDate(application.applied_on)}`,
    application.follow_up_on === null ? null : `Follow up ${formatDate(application.follow_up_on)}`,
  ].filter((value) => value !== null)

  return (
    <article aria-labelledby={headingId} className="grid gap-1 rounded border border-slate-200 p-4">
      <h2 id={headingId} className="text-lg font-semibold">
        <Link to={`/saved-jobs/${String(job.id)}`} className="hover:underline">
          {job.title}
        </Link>
      </h2>
      {details !== '' && <p className="text-slate-700">{details}</p>}
      <p className="flex flex-wrap items-center gap-2 text-sm">
        <span className="rounded border border-slate-300 px-2 py-0.5 font-medium">
          {applicationStatusLabels[application.status]}
        </span>
        {dates.length > 0 && <span className="text-slate-600">{dates.join(' · ')}</span>}
        {isFollowUpDue(application.status, application.follow_up_on) && (
          <span className="font-medium text-amber-800">Follow-up due</span>
        )}
      </p>
      <p className="text-sm text-slate-500">{job.source_name}</p>
    </article>
  )
}
