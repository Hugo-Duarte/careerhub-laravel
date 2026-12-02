import { ApiError } from './client'
import { isRecord, isString } from './typeGuards'

export type ValidationErrors = Record<string, string[]>

/** Field errors from a Laravel 422 response, keyed by dotted path (e.g. `skills.0.name`). */
export function validationErrors(error: unknown): ValidationErrors {
  if (
    !(error instanceof ApiError) ||
    error.status !== 422 ||
    !isRecord(error.body) ||
    !isRecord(error.body.errors)
  ) {
    return {}
  }
  const result: ValidationErrors = {}
  for (const [field, messages] of Object.entries(error.body.errors)) {
    if (Array.isArray(messages)) {
      result[field] = messages.filter(isString)
    }
  }
  return result
}
