import { ApiError } from '../../../shared/api/client'

export function jobErrorMessage(error: unknown): string {
  if (error instanceof ApiError) {
    if (error.isNetworkError) {
      return 'CareerHub could not be reached. Check your connection and try again.'
    }
    if (error.status === 429) {
      return 'Too many job searches in a short time. Please wait a minute and try again.'
    }
    if (error.status === 502 || error.status === 503) {
      return 'Job search is temporarily unavailable. Please try again shortly.'
    }
    if (error.status === 422) {
      return 'Please check your search criteria.'
    }
  }
  return 'Jobs could not be loaded.'
}
