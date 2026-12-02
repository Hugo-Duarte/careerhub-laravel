import { describe, expect, it } from 'vitest'
import { testProfile } from '../../../mocks/fixtures'
import {
  emptyEmployment,
  emptySkill,
  nextRowId,
  toFormState,
  toProfileRequest,
} from './profileFormMapper'

describe('profile form mapping', () => {
  it('round-trips a profile through the form state unchanged', () => {
    expect(toProfileRequest(toFormState(testProfile))).toEqual(testProfile)
  })

  it('starts an empty form for a user without a profile', () => {
    const request = toProfileRequest(toFormState(null))

    expect(request).toEqual({
      headline: '',
      current_role: null,
      summary: null,
      skills: [],
      employments: [],
      preferences: {
        target_roles: [],
        preferred_locations: [],
        contract_types: [],
        working_hours: [],
        working_arrangements: [],
        salary_min_annual: null,
        salary_max_annual: null,
      },
    })
  })

  it('trims text, drops blank lines and converts empty inputs to null', () => {
    const form = toFormState(null)
    form.headline = '  Engineer  '
    form.currentRole = '   '
    form.targetRoles = 'Lead Developer\n\n  Architect  \n'
    form.salaryMinAnnual = '45000'
    form.skills = [{ ...emptySkill(0), name: ' Go ', yearsOfExperience: '' }]
    form.employments = [
      {
        ...emptyEmployment(0),
        employer: 'Example',
        jobTitle: 'Dev',
        startMonth: '2021-04',
        responsibilities: 'One\n\nTwo',
      },
    ]

    const request = toProfileRequest(form)

    expect(request.headline).toBe('Engineer')
    expect(request.current_role).toBeNull()
    expect(request.preferences.target_roles).toEqual(['Lead Developer', 'Architect'])
    expect(request.preferences.salary_min_annual).toBe(45000)
    expect(request.preferences.salary_max_annual).toBeNull()
    expect(request.skills).toEqual([
      { name: 'Go', category: 'programming_language', years_of_experience: null },
    ])
    expect(request.employments[0]).toMatchObject({
      location: null,
      end_month: null,
      responsibilities: ['One', 'Two'],
      achievements: [],
    })
  })

  it('builds the same form state, including row ids, every time it is called', () => {
    expect(toFormState(testProfile)).toEqual(toFormState(testProfile))
    expect(toFormState(testProfile).skills.map((skill) => skill.rowId)).toEqual([0, 1])
  })
})

describe('nextRowId', () => {
  it('returns an id that no current row uses, also after rows were removed', () => {
    expect(nextRowId([])).toBe(0)
    expect(nextRowId([{ rowId: 0 }, { rowId: 1 }])).toBe(2)
    expect(nextRowId([{ rowId: 2 }])).toBe(3)
  })
})
