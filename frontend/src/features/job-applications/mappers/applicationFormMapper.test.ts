import { describe, expect, it } from 'vitest'
import { testApplication } from '../../../mocks/fixtures'
import {
  emptyApplicationForm,
  toApplicationForm,
  toApplicationRequest,
} from './applicationFormMapper'

describe('applicationFormMapper', () => {
  it('fills the form from an application and maps it back unchanged', () => {
    const form = toApplicationForm(testApplication)

    expect(form).toEqual({
      status: 'interviewing',
      appliedOn: '2026-12-01',
      followUpOn: '2026-12-15',
      notes: 'First interview booked.',
    })
    expect(toApplicationRequest(form)).toEqual({
      status: 'interviewing',
      applied_on: '2026-12-01',
      follow_up_on: '2026-12-15',
      notes: 'First interview booked.',
    })
  })

  it('sends empty and blank fields as null', () => {
    expect(toApplicationRequest({ ...emptyApplicationForm, notes: '   ' })).toEqual({
      status: 'applied',
      applied_on: null,
      follow_up_on: null,
      notes: null,
    })
  })

  it('starts an empty form from missing dates and notes', () => {
    expect(
      toApplicationForm({ ...testApplication, applied_on: null, follow_up_on: null, notes: null }),
    ).toMatchObject({ appliedOn: '', followUpOn: '', notes: '' })
  })
})
