import { useState, type ReactNode } from 'react'
import { ApiError } from '../../../shared/api/client'
import { isRecord, isString } from '../../../shared/api/typeGuards'
import { validationErrors } from '../../../shared/api/validationErrors'
import { Button } from '../../../shared/components/Button'
import { ErrorAlert } from '../../../shared/components/ErrorAlert'
import { LoadingStatus } from '../../../shared/components/LoadingStatus'
import { formatDate } from '../../../shared/formatting/formatters'
import type { JobApplicationDto, JobApplicationRequestDto } from '../dtos/JobApplicationDto'
import {
  useDeleteJobApplication,
  useJobApplication,
  useTrackJobApplication,
  useUpdateJobApplication,
} from '../hooks/useJobApplications'
import { emptyApplicationForm, toApplicationForm } from '../mappers/applicationFormMapper'
import { ApplicationForm } from './ApplicationForm'
import { applicationStatusLabels, isFollowUpDue } from './applicationLabels'

function serverMessage(error: ApiError, fallback: string): string {
  return isRecord(error.body) && isString(error.body.message) ? error.body.message : fallback
}

/** A 404 or 409 means the stored application differs from the one shown: reload to continue. */
function isOutOfDate(error: unknown): boolean {
  return error instanceof ApiError && (error.status === 404 || error.status === 409)
}

function saveErrorMessage(error: unknown): string {
  if (error instanceof ApiError) {
    if (error.status === 422) {
      return Object.keys(validationErrors(error)).length > 0
        ? 'Please correct the highlighted fields.'
        : serverMessage(error, 'Please check the application details.')
    }
    if (isOutOfDate(error)) {
      return serverMessage(error, 'This application has changed. Reload to see the latest version.')
    }
    if (error.isNetworkError) {
      return 'CareerHub could not be reached. Please try again.'
    }
  }
  return 'The application could not be saved. Please try again.'
}

/**
 * The application as it was when editing began; null when tracking a new one. Background
 * refreshes of the query must not change what the open form creates or updates.
 */
interface EditSession {
  original: JobApplicationDto | null
}

export function ApplicationPanel({ savedJobId }: { savedJobId: string }) {
  const { data, isPending, isError, refetch, isFetching } = useJobApplication(savedJobId)
  const [session, setSession] = useState<EditSession | null>(null)
  const endSession = () => {
    setSession(null)
  }

  return (
    <section aria-labelledby="application-heading" className="grid gap-3">
      <h2 id="application-heading" className="text-lg font-semibold">
        Application
      </h2>
      {session !== null ? (
        <EditApplication
          savedJobId={savedJobId}
          application={session.original}
          onReload={() => void refetch()}
          onDone={endSession}
        />
      ) : isPending ? (
        <LoadingStatus>Loading your application…</LoadingStatus>
      ) : isError ? (
        <ErrorAlert onRetry={() => void refetch()} isRetrying={isFetching}>
          Your application for this job could not be loaded.
        </ErrorAlert>
      ) : data === null ? (
        <div className="grid justify-items-start gap-2">
          <p className="text-slate-700">You are not tracking an application for this job.</p>
          <Button
            variant="primary"
            onClick={() => {
              setSession({ original: null })
            }}
          >
            Track application
          </Button>
        </div>
      ) : (
        <ApplicationDetails
          savedJobId={savedJobId}
          application={data}
          onEdit={() => {
            setSession({ original: data })
          }}
        />
      )}
    </section>
  )
}

interface EditApplicationProps {
  savedJobId: string
  application: JobApplicationDto | null
  onReload: () => void
  onDone: () => void
}

function EditApplication({ savedJobId, application, onReload, onDone }: EditApplicationProps) {
  const track = useTrackJobApplication()
  const update = useUpdateJobApplication()
  const mutation = application === null ? track : update

  function submit(request: JobApplicationRequestDto) {
    if (application === null) {
      track.mutate({ savedJobId, request }, { onSuccess: onDone })
    } else {
      update.mutate(
        {
          savedJobId,
          request: { ...request, id: application.id, version: application.version },
        },
        { onSuccess: onDone },
      )
    }
  }

  return (
    <div className="grid gap-3">
      {mutation.isError && (
        <div role="alert" className="grid gap-2 rounded border border-red-300 bg-red-50 p-3">
          <p className="text-red-800">{saveErrorMessage(mutation.error)}</p>
          {isOutOfDate(mutation.error) && (
            <Button
              className="justify-self-start"
              onClick={() => {
                onReload()
                onDone()
              }}
            >
              Reload
            </Button>
          )}
        </div>
      )}
      <ApplicationForm
        initial={application === null ? emptyApplicationForm : toApplicationForm(application)}
        submitLabel={application === null ? 'Track application' : 'Save application'}
        isSubmitting={mutation.isPending}
        errors={validationErrors(mutation.error)}
        onSubmit={submit}
        onCancel={onDone}
      />
    </div>
  )
}

interface ApplicationDetailsProps {
  savedJobId: string
  application: JobApplicationDto
  onEdit: () => void
}

function ApplicationDetails({ savedJobId, application, onEdit }: ApplicationDetailsProps) {
  const isDue = isFollowUpDue(application.status, application.follow_up_on)

  return (
    <div className="grid gap-3">
      <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
        <Detail term="Status">{applicationStatusLabels[application.status]}</Detail>
        <Detail term="Applied">
          {application.applied_on === null ? 'Not yet' : formatDate(application.applied_on)}
        </Detail>
        <Detail term="Follow up">
          {application.follow_up_on === null ? (
            'No date set'
          ) : (
            <>
              {formatDate(application.follow_up_on)}
              {isDue && <span className="ml-2 font-medium text-amber-800">Follow-up due</span>}
            </>
          )}
        </Detail>
      </dl>
      {application.notes !== null && (
        <p className="whitespace-pre-line rounded border border-slate-200 p-3">
          {application.notes}
        </p>
      )}
      <div className="flex flex-wrap items-start gap-3">
        <Button onClick={onEdit}>Edit application</Button>
        <StopTracking savedJobId={savedJobId} />
      </div>
    </div>
  )
}

function StopTracking({ savedJobId }: { savedJobId: string }) {
  const remove = useDeleteJobApplication()
  const [isConfirming, setIsConfirming] = useState(false)

  if (!isConfirming) {
    return (
      <Button
        onClick={() => {
          setIsConfirming(true)
        }}
      >
        Stop tracking
      </Button>
    )
  }

  return (
    <div className="grid gap-2">
      <p>Stop tracking this application? Its status, dates and notes will be deleted.</p>
      <div className="flex gap-3">
        <Button
          variant="danger"
          disabled={remove.isPending}
          onClick={() => {
            remove.mutate({ savedJobId })
          }}
        >
          {remove.isPending ? 'Stopping…' : 'Stop tracking'}
        </Button>
        <Button
          disabled={remove.isPending}
          onClick={() => {
            setIsConfirming(false)
            remove.reset()
          }}
        >
          Cancel
        </Button>
      </div>
      {remove.isError && (
        <p role="alert" className="text-red-800">
          The application could not be removed. Please try again.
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
