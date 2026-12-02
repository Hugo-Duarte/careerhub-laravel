import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { beforeEach, describe, expect, it } from 'vitest'
import { testProfile } from '../../../mocks/fixtures'
import { signedInHandlers } from '../../../mocks/handlers'
import { server } from '../../../mocks/server'
import { renderRoute } from '../../../test/render'
import type { ProfessionalProfileDto } from '../dtos/ProfessionalProfileDto'

function profileStore(initial: ProfessionalProfileDto | null) {
  const state = { profile: initial, requests: [] as { method: string; body: unknown }[] }
  server.use(
    http.get('/api/profile', () =>
      state.profile === null
        ? HttpResponse.json({ message: 'None.' }, { status: 404 })
        : HttpResponse.json({ data: state.profile }),
    ),
    http.post('/api/profile', async ({ request }) => {
      const body = (await request.json()) as ProfessionalProfileDto
      state.requests.push({ method: 'POST', body })
      state.profile = body
      return HttpResponse.json({ data: body }, { status: 201 })
    }),
    http.put('/api/profile', async ({ request }) => {
      const body = (await request.json()) as ProfessionalProfileDto
      state.requests.push({ method: 'PUT', body })
      state.profile = body
      return HttpResponse.json({ data: body })
    }),
  )
  return state
}

describe('EditProfilePage', () => {
  beforeEach(() => {
    server.use(...signedInHandlers())
  })

  it('creates a profile with skills and employment, then shows it', async () => {
    const store = profileStore(null)
    const user = userEvent.setup()
    const { router } = renderRoute('/profile/edit')

    expect(await screen.findByRole('heading', { name: 'Create your profile' })).toBeInTheDocument()
    await user.type(screen.getByLabelText('Professional headline'), 'Platform engineer')
    await user.click(screen.getByRole('button', { name: 'Add skill' }))
    await user.type(screen.getByLabelText('Skill 1 name'), 'Go')
    await user.selectOptions(screen.getByLabelText('Skill 1 category'), 'Programming language')
    await user.type(screen.getByLabelText('Skill 1 years of experience'), '3')
    await user.click(screen.getByRole('button', { name: 'Add employment' }))
    await user.type(screen.getByLabelText('Employment 1 employer'), 'Example Ltd')
    await user.type(screen.getByLabelText('Employment 1 job title'), 'Engineer')
    await user.type(screen.getByLabelText('Employment 1 start month'), '2021-04')
    await user.type(screen.getByLabelText('Employment 1 achievements'), 'Built the platform')
    await user.click(screen.getByLabelText('Remote'))
    await user.type(screen.getByLabelText('Minimum annual salary (£)'), '60000')
    await user.click(screen.getByRole('button', { name: 'Create profile' }))

    expect(await screen.findByRole('heading', { name: 'Professional profile' })).toBeInTheDocument()
    expect(router.state.location.pathname).toBe('/profile')
    expect(store.requests).toHaveLength(1)
    expect(store.requests[0]).toMatchObject({
      method: 'POST',
      body: {
        headline: 'Platform engineer',
        skills: [{ name: 'Go', category: 'programming_language', years_of_experience: 3 }],
        employments: [
          {
            employer: 'Example Ltd',
            job_title: 'Engineer',
            start_month: '2021-04',
            end_month: null,
            achievements: ['Built the platform'],
          },
        ],
        preferences: { working_arrangements: ['remote'], salary_min_annual: 60000 },
      },
    })
    expect(screen.getByText('Platform engineer')).toBeInTheDocument()
  })

  it('edits an existing profile with PUT, including removing list entries', async () => {
    const store = profileStore(testProfile)
    const user = userEvent.setup()
    renderRoute('/profile/edit')

    const headline = await screen.findByLabelText('Professional headline')
    expect(headline).toHaveValue('Backend engineer')
    await user.clear(headline)
    await user.type(headline, 'Lead engineer')
    await user.click(screen.getByRole('button', { name: 'Remove skill 2' }))
    await user.click(screen.getByRole('button', { name: 'Remove employment 1' }))
    await user.click(screen.getByRole('button', { name: 'Save changes' }))

    expect(await screen.findByText('Lead engineer')).toBeInTheDocument()
    expect(store.requests).toHaveLength(1)
    expect(store.requests[0]?.method).toBe('PUT')
    expect(store.requests[0]?.body).toMatchObject({
      headline: 'Lead engineer',
      skills: [{ name: 'PHP' }],
      employments: [],
    })
  })

  it('keeps the remaining rows in place when an earlier row is removed', async () => {
    profileStore(testProfile)
    const user = userEvent.setup()
    renderRoute('/profile/edit')

    const secondSkill = await screen.findByLabelText('Skill 2 name')
    const secondSkillName = (secondSkill as HTMLInputElement).value
    secondSkill.focus()
    await user.click(screen.getByRole('button', { name: 'Remove skill 1' }))

    expect(secondSkill).toBeInTheDocument()
    expect(secondSkill).toHaveValue(secondSkillName)
    expect(screen.getByLabelText('Skill 1 name')).toBe(secondSkill)
  })

  it('adds a new empty row after rows were removed, without disturbing existing rows', async () => {
    profileStore(testProfile)
    const user = userEvent.setup()
    renderRoute('/profile/edit')

    const secondSkill = await screen.findByLabelText('Skill 2 name')
    await user.click(screen.getByRole('button', { name: 'Remove skill 1' }))
    await user.click(screen.getByRole('button', { name: 'Add skill' }))

    expect(screen.getByLabelText('Skill 1 name')).toBe(secondSkill)
    expect(screen.getByLabelText('Skill 2 name')).not.toBe(secondSkill)
    expect(screen.getByLabelText('Skill 2 name')).toHaveValue('')
  })

  it('shows server validation errors next to the fields and stays on the form', async () => {
    profileStore(null)
    server.use(
      http.post('/api/profile', () =>
        HttpResponse.json(
          {
            message: 'Invalid.',
            errors: {
              headline: ['The headline field is required.'],
              'skills.0.name': ['The skill name has already been taken.'],
            },
          },
          { status: 422 },
        ),
      ),
    )
    const user = userEvent.setup()
    const { router } = renderRoute('/profile/edit')

    await user.type(await screen.findByLabelText('Professional headline'), 'x')
    await user.click(screen.getByRole('button', { name: 'Add skill' }))
    await user.type(screen.getByLabelText('Skill 1 name'), 'PHP')
    await user.click(screen.getByRole('button', { name: 'Create profile' }))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Please correct the highlighted fields.',
    )
    expect(screen.getByLabelText('Professional headline')).toHaveAccessibleDescription(
      'The headline field is required.',
    )
    expect(screen.getByLabelText('Skill 1 name')).toHaveAttribute('aria-invalid', 'true')
    expect(screen.getByText('The skill name has already been taken.')).toBeInTheDocument()
    expect(router.state.location.pathname).toBe('/profile/edit')
  })

  it('reloads the profile when one was created elsewhere (409)', async () => {
    const store = profileStore(null)
    server.use(
      http.post('/api/profile', () => {
        store.profile = testProfile
        return HttpResponse.json({ message: 'Exists.' }, { status: 409 })
      }),
    )
    const user = userEvent.setup()
    renderRoute('/profile/edit')

    await user.type(await screen.findByLabelText('Professional headline'), 'Mine')
    await user.click(screen.getByRole('button', { name: 'Create profile' }))

    expect(await screen.findByRole('heading', { name: 'Edit your profile' })).toBeInTheDocument()
    expect(screen.getByRole('alert')).toHaveTextContent('changed elsewhere and has been reloaded')
    await waitFor(() => {
      expect(screen.getByLabelText('Professional headline')).toHaveValue('Backend engineer')
    })
  })

  it('switches to creating when the profile no longer exists (404 on update)', async () => {
    const store = profileStore(testProfile)
    server.use(
      http.put('/api/profile', () => {
        store.profile = null
        return HttpResponse.json({ message: 'None.' }, { status: 404 })
      }),
    )
    const user = userEvent.setup()
    renderRoute('/profile/edit')

    await screen.findByLabelText('Professional headline')
    await user.click(screen.getByRole('button', { name: 'Save changes' }))

    expect(await screen.findByRole('heading', { name: 'Create your profile' })).toBeInTheDocument()
    expect(screen.getByRole('alert')).toHaveTextContent('changed elsewhere and has been reloaded')
  })

  it('returns to the profile page on cancel without saving', async () => {
    const store = profileStore(testProfile)
    const user = userEvent.setup()
    const { router } = renderRoute('/profile/edit')

    await user.click(await screen.findByRole('button', { name: 'Cancel' }))

    await waitFor(() => {
      expect(router.state.location.pathname).toBe('/profile')
    })
    expect(store.requests).toHaveLength(0)
  })
})
