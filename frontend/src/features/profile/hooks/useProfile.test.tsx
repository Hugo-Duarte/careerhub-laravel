import { CancelledError } from '@tanstack/react-query'
import { act, renderHook, waitFor } from '@testing-library/react'
import { http, HttpResponse } from 'msw'
import type { ReactNode } from 'react'
import { beforeEach, describe, expect, it } from 'vitest'
import { AppProviders } from '../../../app/AppProviders'
import { createQueryClient } from '../../../app/queryClient'
import { demoProfile, demoUser } from '../../../mocks/handlers'
import { server } from '../../../mocks/server'
import { currentUserQueryKey } from '../../../shared/session/sessionCache'
import { useLogin, useLogout } from '../../auth/hooks/useAuth'
import { AuthRepository } from '../../auth/repositories/AuthRepository'
import type { AuthenticatedUserDto } from '../../auth/dtos/AuthenticatedUserDto'
import { HealthRepository } from '../../health/repositories/HealthRepository'
import { JobRepository } from '../../jobs/repositories/JobRepository'
import { ProfileRepository } from '../repositories/ProfileRepository'
import { profileQueryKey, useCreateProfile, useUpdateProfile } from './useProfile'

const otherUser: AuthenticatedUserDto = { id: 2, name: 'Other User', email: 'other@example.test' }

function deferredProfileResponse(method: 'get' | 'post' | 'put') {
  let release = () => {}
  const released = new Promise<void>((resolve) => {
    release = resolve
  })
  let received = false
  server.use(
    http[method]('/api/profile', async () => {
      received = true
      await released
      return HttpResponse.json({ data: demoProfile }, { status: method === 'post' ? 201 : 200 })
    }),
  )
  return { release, wasReceived: () => received }
}

function renderSessionHooks() {
  const queryClient = createQueryClient()
  queryClient.setQueryData(currentUserQueryKey, demoUser)
  const wrapper = ({ children }: { children: ReactNode }) => (
    <AppProviders
      queryClient={queryClient}
      authRepository={new AuthRepository()}
      healthRepository={new HealthRepository()}
      jobRepository={new JobRepository()}
      profileRepository={new ProfileRepository()}
    >
      {children}
    </AppProviders>
  )
  const { result } = renderHook(
    () => ({
      create: useCreateProfile(),
      update: useUpdateProfile(),
      login: useLogin(),
      logout: useLogout(),
    }),
    { wrapper },
  )
  return { queryClient, result }
}

describe('profile mutations across session changes', () => {
  beforeEach(() => {
    server.use(
      http.post('/api/auth/login', () => HttpResponse.json({ data: otherUser })),
      http.post('/api/auth/logout', () => new HttpResponse(null, { status: 204 })),
    )
  })

  it('caches the saved profile when the session is unchanged', async () => {
    const response = deferredProfileResponse('put')
    const { queryClient, result } = renderSessionHooks()

    act(() => {
      result.current.update.mutate(demoProfile)
    })
    await waitFor(() => {
      expect(response.wasReceived()).toBe(true)
    })
    response.release()

    await waitFor(() => {
      expect(result.current.update.isSuccess).toBe(true)
    })
    expect(queryClient.getQueryData(profileQueryKey)).toEqual(demoProfile)
  })

  it.each(['put', 'post'] as const)(
    'does not repopulate the profile after logout when a %s completes late',
    async (method) => {
      const response = deferredProfileResponse(method)
      const { queryClient, result } = renderSessionHooks()
      const save = () => (method === 'put' ? result.current.update : result.current.create)

      act(() => {
        save().mutate(demoProfile)
      })
      await waitFor(() => {
        expect(response.wasReceived()).toBe(true)
      })
      await act(() => result.current.logout.mutateAsync())
      response.release()

      await waitFor(() => {
        expect(save().isSuccess).toBe(true)
      })
      expect(queryClient.getQueryData(currentUserQueryKey)).toBeNull()
      expect(queryClient.getQueryData(profileQueryKey)).toBeUndefined()
    },
  )

  it("does not show the previous user's profile to the next user who signs in", async () => {
    const response = deferredProfileResponse('put')
    const { queryClient, result } = renderSessionHooks()

    act(() => {
      result.current.update.mutate(demoProfile)
    })
    await waitFor(() => {
      expect(response.wasReceived()).toBe(true)
    })
    await act(() => result.current.logout.mutateAsync())
    await act(() =>
      result.current.login.mutateAsync({ email: otherUser.email, password: 'synthetic-password' }),
    )
    response.release()

    await waitFor(() => {
      expect(result.current.update.isSuccess).toBe(true)
    })
    expect(queryClient.getQueryData(currentUserQueryKey)).toEqual(otherUser)
    expect(queryClient.getQueryData(profileQueryKey)).toBeUndefined()
  })

  it('cancels a profile request in flight at logout and does not cache its result', async () => {
    const response = deferredProfileResponse('get')
    const { queryClient, result } = renderSessionHooks()
    const repository = new ProfileRepository()

    const outcome = queryClient
      .query({ queryKey: profileQueryKey, queryFn: () => repository.getProfile() })
      .catch((error: unknown) => error)
    await waitFor(() => {
      expect(response.wasReceived()).toBe(true)
    })
    await act(() => result.current.logout.mutateAsync())
    response.release()

    expect(await outcome).toBeInstanceOf(CancelledError)
    expect(queryClient.getQueryData(profileQueryKey)).toBeUndefined()
  })
})
