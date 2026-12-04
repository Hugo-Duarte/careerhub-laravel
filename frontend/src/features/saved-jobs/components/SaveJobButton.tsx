import { Link } from 'react-router'
import { ApiError } from '../../../shared/api/client'
import { Button } from '../../../shared/components/Button'
import { useImportJob } from '../hooks/useSavedJobs'

interface SaveJobButtonProps {
  source: string
  jobId: string
}

function saveErrorMessage(error: unknown): string {
  if (error instanceof ApiError) {
    if (error.isNetworkError) {
      return 'CareerHub could not be reached. Check your connection and try again.'
    }
    if (error.status === 404) {
      return 'This job is no longer available, so it could not be saved.'
    }
    if (error.status === 429) {
      return 'Too many job requests in a short time. Please wait a minute and try again.'
    }
    if (error.status === 502 || error.status === 503) {
      return 'The job could not be fetched from the job site. Please try again shortly.'
    }
  }
  return 'The job could not be saved. Please try again.'
}

function isAlreadySaved(error: unknown): boolean {
  return error instanceof ApiError && error.status === 409
}

/** Saves a search result to the user's saved jobs as a snapshot taken by the backend. */
export function SaveJobButton({ source, jobId }: SaveJobButtonProps) {
  const importJob = useImportJob()

  if (importJob.isSuccess) {
    return (
      <p role="status" className="text-green-800">
        Saved.{' '}
        <Link to={`/saved-jobs/${String(importJob.data.id)}`} className="underline">
          View saved job
        </Link>
      </p>
    )
  }

  if (isAlreadySaved(importJob.error)) {
    return (
      <p role="status">
        This job is already in your{' '}
        <Link to="/saved-jobs" className="underline">
          saved jobs
        </Link>
        .
      </p>
    )
  }

  return (
    <div className="grid justify-items-start gap-2">
      <Button
        variant="primary"
        disabled={importJob.isPending}
        onClick={() => {
          importJob.mutate({ source, job_id: jobId })
        }}
      >
        {importJob.isPending ? 'Saving…' : 'Save job'}
      </Button>
      {importJob.isError && (
        <p role="alert" className="text-red-800">
          {saveErrorMessage(importJob.error)}
        </p>
      )}
    </div>
  )
}
