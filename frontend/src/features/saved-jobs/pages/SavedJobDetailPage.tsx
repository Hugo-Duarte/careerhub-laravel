import { useState, type ReactNode } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { Button } from '../../../shared/components/Button'
import { buttonClass } from '../../../shared/components/buttonClass'
import { ErrorAlert } from '../../../shared/components/ErrorAlert'
import { LoadingStatus } from '../../../shared/components/LoadingStatus'
import { PageTitle } from '../../../shared/components/PageTitle'
import { contractTypeLabels, workingHoursLabels } from '../../../shared/employment/employmentTerms'
import { formatDate, safeExternalUrl } from '../../../shared/formatting/formatters'
import { formatSalary } from '../../../shared/salary/salary'
import { ApplicationPanel } from '../../job-applications/components/ApplicationPanel'
import { useJobApplication } from '../../job-applications/hooks/useJobApplications'
import { SuitabilityPanel } from '../../suitability/components/SuitabilityPanel'
import { formatTimestamp } from '../components/savedJobLabels'
import type { SavedJobDto } from '../dtos/SavedJobDto'
import { useDeleteSavedJob, useSavedJob } from '../hooks/useSavedJobs'

function NotFound() {
  return (
    <section className="grid gap-2 rounded border border-slate-200 p-6">
      <h1 className="text-xl font-semibold">Saved job not found</h1>
      <p>
        This job is not in your{' '}
        <Link to="/saved-jobs" className="underline">
          saved jobs
        </Link>
        .
      </p>
    </section>
  )
}

export function SavedJobDetailPage() {
  const { savedJobId = '' } = useParams()

  return (
    <main className="mx-auto grid max-w-3xl gap-6 p-6">
      <Link to="/saved-jobs" className="justify-self-start text-slate-700 hover:underline">
        ← Back to saved jobs
      </Link>
      <SavedJobLoader id={savedJobId} />
    </main>
  )
}

function SavedJobLoader({ id }: { id: string }) {
  const { data: job, isPending, isError, refetch, isFetching } = useSavedJob(id)

  return (
    <>
      <PageTitle>{job ? job.title : 'Saved job'}</PageTitle>
      {isPending ? (
        <LoadingStatus>Loading saved job…</LoadingStatus>
      ) : isError ? (
        <ErrorAlert onRetry={() => void refetch()} isRetrying={isFetching}>
          This saved job could not be loaded.
        </ErrorAlert>
      ) : job === null ? (
        <NotFound />
      ) : (
        <SavedJobDetails job={job} />
      )}
    </>
  )
}

function SavedJobDetails({ job }: { job: SavedJobDto }) {
  const listingUrl = safeExternalUrl(job.listing_url)
  const applicationUrl = safeExternalUrl(job.external_application_url)
  const isProviderJob = !job.is_editable

  return (
    <article className="grid gap-4">
      <header className="grid gap-1">
        <h1 className="text-2xl font-semibold">{job.title}</h1>
        {job.employer_name !== null && (
          <p className="text-lg text-slate-700">{job.employer_name}</p>
        )}
      </header>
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
        <Detail term="Source">{job.source_name}</Detail>
        <Detail term="Saved">{formatTimestamp(job.saved_at)}</Detail>
      </dl>
      {isProviderJob && job.captured_at !== null && (
        <p className="rounded border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">
          A copy of this listing taken from {job.source_name} on {formatTimestamp(job.captured_at)}.
          The listing may have changed since; check the original before applying.
        </p>
      )}
      <ApplicationPanel savedJobId={String(job.id)} />
      <SuitabilityPanel savedJobId={String(job.id)} />
      <section aria-label="Job description" className="grid gap-2">
        <h2 className="text-lg font-semibold">Description</h2>
        {job.description === null ? (
          <p className="text-slate-500">No description was provided.</p>
        ) : (
          <p className="whitespace-pre-line">{job.description}</p>
        )}
      </section>
      <div className="flex flex-wrap gap-4">
        {listingUrl !== null && (
          <ExternalLink href={listingUrl}>
            {isProviderJob ? `View on ${job.source_name}` : 'View the job advert'}
          </ExternalLink>
        )}
        {applicationUrl !== null && (
          <ExternalLink href={applicationUrl}>Apply on the employer&apos;s site</ExternalLink>
        )}
      </div>
      <div className="flex flex-wrap items-start gap-3">
        {job.is_editable && (
          <Link to={`/saved-jobs/${String(job.id)}/edit`} className={buttonClass('secondary')}>
            Edit
          </Link>
        )}
        <DeleteSavedJob id={String(job.id)} />
      </div>
    </article>
  )
}

function DeleteSavedJob({ id }: { id: string }) {
  const navigate = useNavigate()
  const deleteSavedJob = useDeleteSavedJob()
  const { data: application } = useJobApplication(id)
  const [isConfirming, setIsConfirming] = useState(false)

  if (!isConfirming) {
    return (
      <Button
        onClick={() => {
          setIsConfirming(true)
        }}
      >
        Remove from saved jobs
      </Button>
    )
  }

  return (
    <div className="grid gap-2">
      <p>Remove this job from your saved jobs?</p>
      {application && (
        <p className="font-medium text-red-800">
          The application you are tracking for this job, with its status, dates and notes, will be
          deleted too.
        </p>
      )}
      <div className="flex gap-3">
        <Button
          variant="danger"
          disabled={deleteSavedJob.isPending}
          onClick={() => {
            deleteSavedJob.mutate(id, {
              onSuccess: () => {
                void navigate('/saved-jobs')
              },
            })
          }}
        >
          {deleteSavedJob.isPending ? 'Removing…' : 'Remove'}
        </Button>
        <Button
          disabled={deleteSavedJob.isPending}
          onClick={() => {
            setIsConfirming(false)
            deleteSavedJob.reset()
          }}
        >
          Cancel
        </Button>
      </div>
      {deleteSavedJob.isError && (
        <p role="alert" className="text-red-800">
          The job could not be removed. Please try again.
        </p>
      )}
    </div>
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
