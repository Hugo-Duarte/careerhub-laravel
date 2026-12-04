import type { ReactNode } from 'react'
import { Link, useLocation, useParams } from 'react-router'
import { ErrorAlert } from '../../../shared/components/ErrorAlert'
import { LoadingStatus } from '../../../shared/components/LoadingStatus'
import { PageTitle } from '../../../shared/components/PageTitle'
import { contractTypeLabels, workingHoursLabels } from '../../../shared/employment/employmentTerms'
import { formatDate, safeExternalUrl } from '../../../shared/formatting/formatters'
import { formatSalary } from '../../../shared/salary/salary'
import { jobErrorMessage } from '../components/jobErrorMessage'
import { SaveJobButton } from '../../saved-jobs/components/SaveJobButton'
import type { JobDetailDto } from '../dtos/JobDto'
import { useJob } from '../hooks/useJobs'
import { useRetryCountdown } from '../hooks/useRetryCountdown'

function backToResultsPath(state: unknown): string {
  if (typeof state === 'object' && state !== null && 'searchQuery' in state) {
    const { searchQuery } = state
    if (typeof searchQuery === 'string' && searchQuery !== '') {
      return `/jobs?${searchQuery}`
    }
  }
  return '/jobs'
}

export function JobDetailPage() {
  const { jobId = '' } = useParams()
  const location = useLocation()
  const {
    data: job,
    isPending,
    isError,
    error,
    errorUpdatedAt,
    refetch,
    isFetching,
  } = useJob(jobId)
  const retryInSeconds = useRetryCountdown(error, errorUpdatedAt)
  const backPath = backToResultsPath(location.state)

  return (
    <main className="mx-auto grid max-w-3xl gap-6 p-6">
      <PageTitle>{job ? job.title : 'Job details'}</PageTitle>
      <Link to={backPath} className="justify-self-start text-slate-700 hover:underline">
        ← Back to job search
      </Link>
      {isPending ? (
        <LoadingStatus>Loading job…</LoadingStatus>
      ) : isError ? (
        <ErrorAlert
          onRetry={() => void refetch()}
          isRetrying={isFetching}
          retryInSeconds={retryInSeconds}
        >
          {jobErrorMessage(error)}
        </ErrorAlert>
      ) : job === null ? (
        <section className="grid gap-2 rounded border border-slate-200 p-6">
          <h1 className="text-xl font-semibold">Job not available</h1>
          <p>This job is no longer available.</p>
        </section>
      ) : (
        <JobDetails job={job} />
      )}
    </main>
  )
}

function JobDetails({ job }: { job: JobDetailDto }) {
  const listingUrl = safeExternalUrl(job.listing_url)
  const applicationUrl = safeExternalUrl(job.external_application_url)

  return (
    <article className="grid gap-4">
      <header className="grid gap-1">
        <h1 className="text-2xl font-semibold">{job.title}</h1>
        {job.employer_name !== null && (
          <p className="text-lg text-slate-700">{job.employer_name}</p>
        )}
      </header>
      <SaveJobButton key={`${job.source}:${job.id}`} source={job.source} jobId={job.id} />
      <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
        <Detail term="Location">{job.location ?? 'Not specified'}</Detail>
        <Detail term="Salary">{formatSalary(job.salary)}</Detail>
        <Detail term="Contract type">
          {job.contract_type === null ? 'Not specified' : contractTypeLabels[job.contract_type]}
        </Detail>
        <Detail term="Working hours">
          {job.working_hours === null ? 'Not specified' : workingHoursLabels[job.working_hours]}
        </Detail>
        {job.posted_on !== null && <Detail term="Posted">{formatDate(job.posted_on)}</Detail>}
        {job.expires_on !== null && <Detail term="Closes">{formatDate(job.expires_on)}</Detail>}
      </dl>
      <section aria-label="Job description" className="grid gap-2">
        <h2 className="text-lg font-semibold">Description</h2>
        {job.description === '' ? (
          <p className="text-slate-500">No description was provided.</p>
        ) : (
          <p className="whitespace-pre-line">{job.description}</p>
        )}
      </section>
      <div className="flex flex-wrap gap-4">
        {listingUrl !== null && (
          <ExternalLink href={listingUrl}>View on {job.source_name}</ExternalLink>
        )}
        {applicationUrl !== null && (
          <ExternalLink href={applicationUrl}>Apply on the employer&apos;s site</ExternalLink>
        )}
      </div>
      <p className="text-sm text-slate-500">Job listing provided by {job.source_name}.</p>
    </article>
  )
}

function Detail({ term, children }: { term: string; children: ReactNode }) {
  return (
    <>
      <dt className="font-medium">{term}</dt>
      <dd>{children}</dd>
    </>
  )
}

function ExternalLink({ href, children }: { href: string; children: ReactNode }) {
  return (
    <a
      href={href}
      target="_blank"
      rel="noopener noreferrer nofollow"
      className="rounded border border-slate-300 px-4 py-2 font-medium hover:bg-slate-50"
    >
      {children}
    </a>
  )
}
