import { ApiError } from './client'

export type ValidationErrors = Record<string, string[]>

/** Field errors from a Laravel 422 response, keyed by dotted path (e.g. `skills.0.name`). */
export function validationErrors(error: unknown): ValidationErrors {
  if (!(error instanceof ApiError) || error.status !== 422) {
    return {}
  }
  const body = error.body
  if (typeof body !== 'object' || body === null) {
    return {}
  }
  const errors = (body as Record<string, unknown>).errors
  if (typeof errors !== 'object' || errors === null) {
    return {}
  }
  const result: ValidationErrors = {}
  for (const [field, messages] of Object.entries(errors as Record<string, unknown>)) {
    if (Array.isArray(messages)) {
      result[field] = messages.filter((message): message is string => typeof message === 'string')
    }
  }
  return result
}
