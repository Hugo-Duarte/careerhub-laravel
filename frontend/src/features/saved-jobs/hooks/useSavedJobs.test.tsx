import { act, renderHook, waitFor } from '@testing-library/react'
import { http, HttpResponse } from 'msw'
import { beforeEach, describe, expect, it } from 'vitest'
import { createQueryClient } from '../../../app/queryClient'
import { savedJobsResponse, testManualJob, testSavedJob, testUser } from '../../../mocks/fixtures'
import { server } from '../../../mocks/server'
import { currentUserQueryKey } from '../../../shared/session/sessionCache'
import { appProvidersWrapper } from '../../../test/render'
import { useLogout } from '../../auth/hooks/useAuth'
import {
  savedJobsQueryKey,
  useCreateManualJob,
  useDeleteSavedJob,
  useImportJob,
  useSavedJobs,
} from './useSavedJobs'

const manualRequest = {
  title: 'Platform Engineer',
  employer_name: null,
  location: null,
  salary: null,
  posted_on: null,
  expires_on: null,
  description: null,
  contract_type: null,
  working_hours: null,
  listing_url: null,
}

function deferredImport() {
  let release = () => {}
  const released = new Promise<void>((resolve) => {
    release = resolve
  })
  let received = false
  server.use(
    http.post('/api/saved-jobs/imports', async () => {
      received = true
      await released
      return HttpResponse.json({ data: testSavedJob }, { status: 201 })
    }),
  )
  return { release, wasReceived: () => received }
}

function renderSavedJobHooks() {
  const queryClient = createQueryClient()
  queryClient.setQueryData(currentUserQueryKey, testUser)
  const { result } = renderHook(
    () => ({
      list: useSavedJobs(1),
      create: useCreateManualJob(),
      importJob: useImportJob(),
      remove: useDeleteSavedJob(),
      logout: useLogout(),
    }),
    { wrapper: appProvidersWrapper(queryClient) },
  )
  return { queryClient, result }
}

describe('saved job hooks', () => {
  beforeEach(() => {
    server.use(http.post('/api/auth/logout', () => new HttpResponse(null, { status: 204 })))
  })

  it('caches a created job and refreshes the list', async () => {
    let listRequests = 0
    server.use(
      http.get('/api/saved-jobs', () => {
        listRequests += 1
        return HttpResponse.json(savedJobsResponse(listRequests === 1 ? [] : [testManualJob]))
      }),
      http.post('/api/saved-jobs', () =>
        HttpResponse.json({ data: testManualJob }, { status: 201 }),
      ),
    )
    const { queryClient, result } = renderSavedJobHooks()
    await waitFor(() => {
      expect(result.current.list.isSuccess).toBe(true)
    })

    await act(() => result.current.create.mutateAsync(manualRequest))

    expect(
      queryClient.getQueryData([...savedJobsQueryKey, 'detail', String(testManualJob.id)]),
    ).toEqual(testManualJob)
    await waitFor(() => {
      expect(result.current.list.data?.meta.total).toBe(1)
    })
  })

  it('removes a deleted job from the cache', async () => {
    server.use(http.delete('/api/saved-jobs/:id', () => new HttpResponse(null, { status: 204 })))
    const { queryClient, result } = renderSavedJobHooks()
    queryClient.setQueryData(
      [...savedJobsQueryKey, 'detail', String(testManualJob.id)],
      testManualJob,
    )

    await act(() => result.current.remove.mutateAsync(String(testManualJob.id)))

    expect(
      queryClient.getQueryData([...savedJobsQueryKey, 'detail', String(testManualJob.id)]),
    ).toBeUndefined()
  })

  it('does not cache a saved job when the save completes after logout', async () => {
    const response = deferredImport()
    const { queryClient, result } = renderSavedJobHooks()

    act(() => {
      result.current.importJob.mutate({ source: 'reed', job_id: '1001' })
    })
    await waitFor(() => {
      expect(response.wasReceived()).toBe(true)
    })
    await act(() => result.current.logout.mutateAsync())
    response.release()

    await waitFor(() => {
      expect(result.current.importJob.isSuccess).toBe(true)
    })
    expect(queryClient.getQueryData(currentUserQueryKey)).toBeNull()
    expect(
      queryClient.getQueryData([...savedJobsQueryKey, 'detail', String(testSavedJob.id)]),
    ).toBeUndefined()
  })
})
