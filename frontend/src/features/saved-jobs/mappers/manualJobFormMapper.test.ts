import { describe, expect, it } from 'vitest'
import { testManualJob } from '../../../mocks/fixtures'
import { toManualJobFormState, toManualJobRequest } from './manualJobFormMapper'

describe('manualJobFormMapper', () => {
  it('starts a new job with only a visible currency and period default', () => {
    const form = toManualJobFormState(null)

    expect(form.title).toBe('')
    expect(form.salaryCurrency).toBe('GBP')
    expect(form.salaryPeriod).toBe('year')
    expect(toManualJobRequest({ ...form, title: 'Backend Engineer' })).toEqual({
      title: 'Backend Engineer',
      employer_name: null,
      location: null,
      salary: null,
      posted_on: null,
      expires_on: null,
      description: null,
      contract_type: null,
      working_hours: null,
      listing_url: null,
    })
  })

  it('round-trips an existing manual job', () => {
    expect(toManualJobRequest(toManualJobFormState(testManualJob))).toEqual({
      title: 'Platform Engineer',
      employer_name: 'Fictional Widgets plc',
      location: 'Sampleton',
      salary: { minimum: 50000, maximum: 60000, currency: 'GBP', period: 'year' },
      posted_on: null,
      expires_on: '2026-12-20',
      description: 'Run the platform.',
      contract_type: 'contract',
      working_hours: 'part_time',
      listing_url: 'https://jobs.example.test/platform-engineer',
    })
  })

  it('keeps an existing job without currency or period unspecified', () => {
    const form = toManualJobFormState({
      ...testManualJob,
      salary: {
        minimum: 50000,
        maximum: null,
        currency: null,
        period: null,
        annual_minimum: null,
        annual_maximum: null,
      },
    })

    expect(form.salaryCurrency).toBe('')
    expect(form.salaryPeriod).toBe('')
  })

  it('trims text, sends blanks as null and upper-cases the currency', () => {
    const request = toManualJobRequest({
      ...toManualJobFormState(null),
      title: '  Data Engineer ',
      employerName: '   ',
      salaryMinimum: '',
      salaryMaximum: '42000.5',
      salaryCurrency: ' eur ',
      salaryPeriod: '',
    })

    expect(request.title).toBe('Data Engineer')
    expect(request.employer_name).toBeNull()
    expect(request.salary).toEqual({
      minimum: null,
      maximum: 42000.5,
      currency: 'EUR',
      period: null,
    })
  })
})
