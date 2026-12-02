import { describe, expect, it } from 'vitest'
import { ApiError } from './client'
import { validationErrors } from './validationErrors'

describe('validationErrors', () => {
  it('returns the field errors of a 422 response', () => {
    const error = new ApiError(422, 'Invalid.', {
      message: 'Invalid.',
      errors: { headline: ['Required.'], 'skills.0.name': ['Too long.', 'Taken.'] },
    })

    expect(validationErrors(error)).toEqual({
      headline: ['Required.'],
      'skills.0.name': ['Too long.', 'Taken.'],
    })
  })

  it('ignores entries that are not lists of messages', () => {
    const error = new ApiError(422, 'Invalid.', {
      errors: { headline: 'Required.', summary: ['Too long.', 42] },
    })

    expect(validationErrors(error)).toEqual({ summary: ['Too long.'] })
  })

  it.each<[string, unknown]>([
    ['another status', new ApiError(409, 'Conflict.', { errors: { headline: ['Taken.'] } })],
    ['a 422 without field errors', new ApiError(422, 'Invalid.', { message: 'Invalid.' })],
    ['a 422 without a body', new ApiError(422, 'Invalid.')],
    ['a non-API error', new Error('Unexpected.')],
  ])('returns no errors for %s', (_case, error) => {
    expect(validationErrors(error)).toEqual({})
  })
})
