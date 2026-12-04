import { ApiError } from '../../../shared/api/client'
import { isRecord, isString } from '../../../shared/api/typeGuards'
import { validationErrors } from '../../../shared/api/validationErrors'

function saveErrorMessage(error: unknown): string | null {
  if (error === null) {
    return null
  }
  if (error instanceof ApiError) {
    if (error.status === 422) {
      if (Object.keys(validationErrors(error)).length > 0) {
        return 'Please correct the highlighted fields.'
      }
      const body = error.body
      return isRecord(body) && isString(body.message)
        ? body.message
        : 'Please check the job details.'
    }
    if (error.status === 404) {
      return 'This job is no longer in your saved jobs.'
    }
    if (error.status === 409) {
      return 'A job saved from a job site cannot be edited.'
    }
    if (error.isNetworkError) {
      return 'CareerHub could not be reached. Please try again.'
    }
  }
  return 'The job could not be saved. Please try again.'
}

export function ManualJobSaveError({ error }: { error: unknown }) {
  const message = saveErrorMessage(error)
  return message === null ? null : (
    <p role="alert" className="rounded border border-red-300 bg-red-50 p-3 text-red-800">
      {message}
    </p>
  )
}
