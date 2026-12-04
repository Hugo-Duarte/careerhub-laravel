import { Link, useNavigate, useParams } from 'react-router'
import { validationErrors } from '../../../shared/api/validationErrors'
import { ErrorAlert } from '../../../shared/components/ErrorAlert'
import { LoadingStatus } from '../../../shared/components/LoadingStatus'
import { PageTitle } from '../../../shared/components/PageTitle'
import { ManualJobForm } from '../components/ManualJobForm'
import { ManualJobSaveError } from '../components/ManualJobSaveError'
import type { SavedJobDto } from '../dtos/SavedJobDto'
import { useSavedJob, useUpdateManualJob } from '../hooks/useSavedJobs'
import { toManualJobFormState } from '../mappers/manualJobFormMapper'

export function EditManualJobPage() {
  const { savedJobId = '' } = useParams()

  return (
    <main className="mx-auto grid max-w-3xl gap-6 p-6">
      <PageTitle>Edit job</PageTitle>
      <EditManualJob id={savedJobId} />
    </main>
  )
}

function EditManualJob({ id }: { id: string }) {
  const { data: job, isPending, isError, refetch, isFetching } = useSavedJob(id)

  if (isPending) {
    return <LoadingStatus>Loading saved job…</LoadingStatus>
  }
  if (isError) {
    return (
      <ErrorAlert onRetry={() => void refetch()} isRetrying={isFetching}>
        This saved job could not be loaded.
      </ErrorAlert>
    )
  }
  if (job === null || !job.is_editable) {
    return <NotEditable />
  }
  return <EditManualJobForm job={job} />
}

function EditManualJobForm({ job }: { job: SavedJobDto }) {
  const navigate = useNavigate()
  const updateManualJob = useUpdateManualJob()
  const detailPath = `/saved-jobs/${String(job.id)}`

  return (
    <>
      <h1 className="text-2xl font-semibold">Edit job</h1>
      <ManualJobSaveError error={updateManualJob.error} />
      <ManualJobForm
        initial={toManualJobFormState(job)}
        submitLabel="Save changes"
        isSubmitting={updateManualJob.isPending}
        errors={validationErrors(updateManualJob.error)}
        onSubmit={(request) => {
          updateManualJob.mutate(
            { id: String(job.id), request },
            {
              onSuccess: () => {
                void navigate(detailPath)
              },
            },
          )
        }}
        onCancel={() => {
          void navigate(detailPath)
        }}
      />
    </>
  )
}

function NotEditable() {
  return (
    <section className="grid gap-2 rounded border border-slate-200 p-6">
      <h1 className="text-xl font-semibold">This job cannot be edited</h1>
      <p>
        Only jobs you added yourself can be edited. Jobs saved from a job site keep the details they
        were saved with. Back to your{' '}
        <Link to="/saved-jobs" className="underline">
          saved jobs
        </Link>
        .
      </p>
    </section>
  )
}
