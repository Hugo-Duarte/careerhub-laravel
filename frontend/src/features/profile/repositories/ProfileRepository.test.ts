import { http, HttpResponse } from 'msw'
import { describe, expect, it } from 'vitest'
import { testProfile } from '../../../mocks/fixtures'
import { server } from '../../../mocks/server'
import { InvalidResponseError } from '../../../shared/api/client'
import { ProfileRepository } from './ProfileRepository'

const repository = new ProfileRepository()

describe('ProfileRepository.getProfile', () => {
  it('returns the profile from the data envelope', async () => {
    server.use(http.get('/api/profile', () => HttpResponse.json({ data: testProfile })))

    await expect(repository.getProfile()).resolves.toEqual(testProfile)
  })

  it('returns null when the user has no profile (404)', async () => {
    await expect(repository.getProfile()).resolves.toBeNull()
  })

  it('rejects a success response that does not match the profile contract', async () => {
    server.use(http.get('/api/profile', () => HttpResponse.json({ data: { headline: 1 } })))

    await expect(repository.getProfile()).rejects.toBeInstanceOf(InvalidResponseError)
  })

  const employment = {
    employer: 'Example Ltd',
    job_title: 'Developer',
    location: null,
    start_month: '2020-01',
    end_month: null,
    responsibilities: ['Build APIs'],
    achievements: [],
  }
  const without = (key: string) =>
    Object.fromEntries(Object.entries(testProfile).filter(([field]) => field !== key))

  it.each<[string, unknown]>([
    ['a missing current role', without('current_role')],
    [
      'an unknown skill category',
      { ...testProfile, skills: [{ name: 'PHP', category: 'wizardry', years_of_experience: 1 }] },
    ],
    [
      'fractional years of experience',
      {
        ...testProfile,
        skills: [{ name: 'PHP', category: 'framework', years_of_experience: 2.5 }],
      },
    ],
    [
      'a missing end month',
      {
        ...testProfile,
        employments: [
          Object.fromEntries(Object.entries(employment).filter(([field]) => field !== 'end_month')),
        ],
      },
    ],
    [
      'a month in the wrong format',
      { ...testProfile, employments: [{ ...employment, start_month: '2020/01' }] },
    ],
    [
      'a responsibility that is not text',
      { ...testProfile, employments: [{ ...employment, responsibilities: [42] }] },
    ],
    [
      'an unknown contract type',
      {
        ...testProfile,
        preferences: { ...testProfile.preferences, contract_types: ['freelance'] },
      },
    ],
    [
      'a salary sent as text',
      { ...testProfile, preferences: { ...testProfile.preferences, salary_min_annual: '50000' } },
    ],
    ['missing preferences', without('preferences')],
  ])('rejects a profile with %s', async (_, profile) => {
    server.use(http.get('/api/profile', () => HttpResponse.json({ data: profile })))

    await expect(repository.getProfile()).rejects.toMatchObject({
      name: 'InvalidResponseError',
      message: 'Unexpected profile response.',
    })
  })

  it('rethrows other failures', async () => {
    server.use(http.get('/api/profile', () => HttpResponse.json({}, { status: 500 })))

    await expect(repository.getProfile()).rejects.toMatchObject({ status: 500 })
  })
})

describe('ProfileRepository.createProfile', () => {
  it('posts the profile and returns the created resource', async () => {
    let body: unknown
    server.use(
      http.post('/api/profile', async ({ request }) => {
        body = await request.json()
        return HttpResponse.json({ data: testProfile }, { status: 201 })
      }),
    )

    await expect(repository.createProfile(testProfile)).resolves.toEqual(testProfile)
    expect(body).toEqual(testProfile)
  })

  it('rejects with a 409 ApiError when a profile already exists', async () => {
    server.use(
      http.post('/api/profile', () => HttpResponse.json({ message: 'Exists.' }, { status: 409 })),
    )

    await expect(repository.createProfile(testProfile)).rejects.toMatchObject({ status: 409 })
  })
})

describe('ProfileRepository.updateProfile', () => {
  it('puts the whole profile and returns the updated resource', async () => {
    let body: unknown
    server.use(
      http.put('/api/profile', async ({ request }) => {
        body = await request.json()
        return HttpResponse.json({ data: testProfile })
      }),
    )

    await expect(repository.updateProfile(testProfile)).resolves.toEqual(testProfile)
    expect(body).toEqual(testProfile)
  })

  it('rejects with the 422 ApiError and its field errors', async () => {
    server.use(
      http.put('/api/profile', () =>
        HttpResponse.json(
          { message: 'Invalid.', errors: { headline: ['The headline field is required.'] } },
          { status: 422 },
        ),
      ),
    )

    await expect(repository.updateProfile(testProfile)).rejects.toMatchObject({
      status: 422,
      body: { errors: { headline: ['The headline field is required.'] } },
    })
  })
})
