import { act, renderHook, waitFor } from '@testing-library/react'
import { http, HttpResponse } from 'msw'
import { describe, expect, it } from 'vitest'
import { createQueryClient } from '../../../app/queryClient'
import { jobApplicationsResponse, testApplication, testUser } from '../../../mocks/fixtures'
import { server } from '../../../mocks/server'
import { currentUserQueryKey } from '../../../shared/session/sessionCache'
import { queryClientWrapper } from '../../../test/render'
import { useLogout } from '../../auth/hooks/useAuth'
import { useDeleteSavedJob } from '../../saved-jobs/hooks/useSavedJobs'
import {
  jobApplicationsQueryKey,
  useJobApplication,
  useJobApplications,
  useTrackJobApplication,
} from './useJobApplications'

const request = {
  status: 'applied',
  applied_on: '2026-12-01',
  follow_up_on: null,
  notes: null,
} as const
const detailKey = [...jobApplicationsQueryKey, 'saved-job', '42']

function renderApplicationHooks() {
  const queryClient = createQueryClient()
  queryClient.setQueryData(currentUserQueryKey, testUser)
  const { result } = renderHook(
    () => ({
      list: useJobApplications(1, null),
      track: useTrackJobApplication(),
      removeSavedJob: useDeleteSavedJob(),
      logout: useLogout(),
    }),
    { wrapper: queryClientWrapper(queryClient) },
  )
  return { queryClient, result }
}

describe('job application hooks', () => {
  it('caches a tracked application and refreshes the list', async () => {
    let listRequests = 0
    server.use(
      http.get('/api/job-applications', () => {
        listRequests += 1
        return HttpResponse.json(
          jobApplicationsResponse(listRequests === 1 ? [] : [testApplication]),
        )
      }),
      http.post('/api/saved-jobs/42/application', () =>
        HttpResponse.json({ data: testApplication }, { status: 201 }),
      ),
    )
    const { queryClient, result } = renderApplicationHooks()
    await waitFor(() => {
      expect(result.current.list.isSuccess).toBe(true)
    })

    await act(() => result.current.track.mutateAsync({ savedJobId: '42', request }))

    expect(queryClient.getQueryData(detailKey)).toEqual(testApplication)
    await waitFor(() => {
      expect(result.current.list.data?.meta.total).toBe(1)
    })
  })

  it('does not cache an application when tracking completes after logout', async () => {
    let release = () => {}
    const released = new Promise<void>((resolve) => {
      release = resolve
    })
    let received = false
    server.use(
      http.post('/api/saved-jobs/42/application', async () => {
        received = true
        await released
        return HttpResponse.json({ data: testApplication }, { status: 201 })
      }),
    )
    const { queryClient, result } = renderApplicationHooks()

    act(() => {
      result.current.track.mutate({ savedJobId: '42', request })
    })
    await waitFor(() => {
      expect(received).toBe(true)
    })
    await act(() => result.current.logout.mutateAsync())
    release()

    await waitFor(() => {
      expect(result.current.track.isSuccess).toBe(true)
    })
    expect(queryClient.getQueryData(detailKey)).toBeUndefined()
  })

  it('reloads the application after its saved job is deleted', async () => {
    let applicationRequests = 0
    server.use(
      http.get('/api/saved-jobs/42/application', () => {
        applicationRequests += 1
        return applicationRequests === 1
          ? HttpResponse.json({ data: testApplication })
          : HttpResponse.json({ message: 'Saved job not found.' }, { status: 404 })
      }),
      http.delete('/api/saved-jobs/42', () => new HttpResponse(null, { status: 204 })),
    )
    const queryClient = createQueryClient()
    queryClient.setQueryData(currentUserQueryKey, testUser)
    const { result } = renderHook(
      () => ({ application: useJobApplication('42'), removeSavedJob: useDeleteSavedJob() }),
      { wrapper: queryClientWrapper(queryClient) },
    )
    await waitFor(() => {
      expect(result.current.application.data).toEqual(testApplication)
    })

    await act(() => result.current.removeSavedJob.mutateAsync('42'))

    await waitFor(() => {
      expect(result.current.application.data).toBeNull()
    })
  })
})
