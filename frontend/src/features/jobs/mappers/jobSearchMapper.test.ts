import { describe, expect, it } from 'vitest'
import {
  formToRequest,
  requestToForm,
  requestToSearchParams,
  searchParamsToRequest,
} from './jobSearchMapper'

describe('jobSearchMapper', () => {
  it('round-trips a search through the URL', () => {
    const request = {
      keywords: 'php',
      location: 'Testford',
      distance_miles: 15,
      salary_min: 30000.5,
      salary_max: 60000,
      contract_types: ['permanent' as const],
      working_hours: ['full_time' as const],
      page: 3,
    }

    expect(searchParamsToRequest(requestToSearchParams(request))).toEqual(request)
  })

  it('has no search without keywords or a location', () => {
    expect(searchParamsToRequest(new URLSearchParams('salary_min=30000&page=2'))).toBeNull()
    expect(searchParamsToRequest(new URLSearchParams('keywords=%20%20'))).toBeNull()
  })

  it('ignores unknown or malformed values from a hand-edited URL', () => {
    const request = searchParamsToRequest(
      new URLSearchParams(
        'keywords=php&page=abc&salary_min=lots&contract_types=freelance&contract_types=contract&working_hours=always',
      ),
    )

    expect(request).toEqual({
      keywords: 'php',
      location: undefined,
      distance_miles: undefined,
      salary_min: undefined,
      salary_max: undefined,
      contract_types: ['contract'],
      working_hours: [],
      page: undefined,
    })
  })

  it('leaves the first page out of the URL', () => {
    expect(requestToSearchParams({ keywords: 'php', page: 1 }).toString()).toBe('keywords=php')
  })

  it('fills the form from a search and turns it back into a first-page request', () => {
    const form = requestToForm({ keywords: 'php', salary_min: 30000, page: 4 })

    expect(form).toEqual({
      keywords: 'php',
      location: '',
      distanceMiles: '',
      salaryMin: '30000',
      salaryMax: '',
      contractTypes: [],
      workingHours: [],
    })
    expect(formToRequest(form)).toEqual({
      keywords: 'php',
      location: undefined,
      distance_miles: undefined,
      salary_min: 30000,
      salary_max: undefined,
      contract_types: [],
      working_hours: [],
    })
  })

  it('trims text and drops a distance without a location', () => {
    expect(
      formToRequest({ ...requestToForm(null), keywords: '  php  ', distanceMiles: '10' }),
    ).toMatchObject({ keywords: 'php', location: undefined, distance_miles: undefined })
  })
})
